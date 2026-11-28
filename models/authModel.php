<?php

declare(strict_types=1);

namespace App\Models;

require_once dirname(__DIR__) . '/controllers/authController.php';

use App\Controllers\AuthController;
use PDOException;

final class AuthModel
{
    private AuthController $controller;

    public function __construct(?AuthController $controller = null)
    {
        $this->controller = $controller ?? new AuthController();
    }

    public function loginForm(): array { return ['errors'=>[], 'old'=>['email'=>'']]; }
    public function registrationForm(): array { return ['errors'=>[], 'old'=>['full_name'=>'','email'=>'']]; }

    public function login(): array
    {
        require_csrf();
        $email = normalize_email((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $errors = [];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) $errors['email'] = 'Enter a valid email address (up to 150 characters).';
        if ($password === '') $errors['password'] = 'Enter your password.';
        if ($errors !== []) return ['errors' => $errors, 'old' => ['email' => $email]];

        $user = $this->controller->findUserByEmail($email);
        if ($user === null || !password_verify($password, $user['password'])) {
            return ['errors' => ['form' => 'The email address or password is incorrect.'], 'old' => ['email' => $email]];
        }
        $this->controller->rehashPasswordIfNeeded((int) $user['user_id'], $user['password'], $password);
        unset($user['password']);
        \App\Core\Auth::signIn($user);
        return ['success' => 'Welcome back, ' . $user['full_name'] . '.'];
    }

    public function register(): array
    {
        require_csrf();
        $name = trim((string) ($_POST['full_name'] ?? ''));
        $email = normalize_email((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');
        $old = ['full_name' => $name, 'email' => $email];
        $errors = [];
        if ($name === '' || mb_strlen($name) > 100) $errors['full_name'] = 'Enter your name (up to 100 characters).';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) $errors['email'] = 'Enter a valid email address (up to 150 characters).';
        $passwordLength = mb_strlen($password, 'UTF-8');
        if ($passwordLength < 8) $errors['password'] = 'Use a password with at least 8 characters.';
        elseif ($passwordLength > 128) $errors['password'] = 'Use a password with no more than 128 characters.';
        elseif (!password_meets_registration_policy($password)) $errors['password'] = 'Include at least one letter, one number, and one special character.';
        elseif (password_hash_algorithm() === PASSWORD_DEFAULT && strlen($password) > 72) $errors['password'] = 'This server can only accept up to 72 bytes for a password.';
        if ($password !== $confirmation) $errors['password_confirmation'] = 'The password confirmation does not match.';
        if ($errors !== []) return ['errors' => $errors, 'old' => $old];
        try {
            $userId = $this->controller->createUserWithDefaultCategories(
                $name,
                $email,
                password_hash($password, password_hash_algorithm(), password_hash_options())
            );
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23505') throw $exception;
            return ['errors' => ['email' => 'An account with this email address already exists.'], 'old' => $old];
        }
        \App\Core\Auth::signIn(['user_id' => $userId, 'full_name' => $name, 'email' => $email]);
        return ['success' => 'Your MoniTrack account is ready.'];
    }

    public function logout(): void
    {
        require_csrf();
        \App\Core\Auth::signOut();
    }
}
