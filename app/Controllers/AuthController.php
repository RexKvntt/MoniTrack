<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Models\User;
use PDOException;

final class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('/');
        }
        View::render('auth/login', ['errors' => [], 'old' => ['email' => '']]);
    }

    public function login(): void
    {
        if (Auth::check()) {
            redirect('/');
        }
        require_csrf();
        $email = normalize_email((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $errors = [];

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if ($password === '') {
            $errors['password'] = 'Enter your password.';
        }

        if ($errors !== []) {
            View::render('auth/login', ['errors' => $errors, 'old' => ['email' => $email]]);
            return;
        }

        $user = User::findByEmail($email);
        if ($user === null || !password_verify($password, $user['password'])) {
            View::render('auth/login', [
                'errors' => ['form' => 'The email address or password is incorrect.'],
                'old' => ['email' => $email],
            ]);
            return;
        }

        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $statement = Database::connection()->prepare('UPDATE users SET password = :password WHERE user_id = :id');
            $statement->execute([
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'id' => $user['user_id'],
            ]);
        }

        Auth::signIn($user);
        flash('success', 'Welcome back, ' . $user['full_name'] . '.');
        redirect('/');
    }

    public function showRegistration(): void
    {
        if (Auth::check()) {
            redirect('/');
        }
        View::render('auth/register', ['errors' => [], 'old' => ['full_name' => '', 'email' => '']]);
    }

    public function register(): void
    {
        if (Auth::check()) {
            redirect('/');
        }
        require_csrf();
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = normalize_email((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');
        $errors = [];

        if ($fullName === '' || mb_strlen($fullName) > 100) {
            $errors['full_name'] = 'Enter your name (up to 100 characters).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $errors['email'] = 'Enter a valid email address (up to 150 characters).';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Use a password with at least 8 characters.';
        } elseif (strlen($password) > 72) {
            $errors['password'] = 'Password must be 72 bytes or fewer.';
        }
        if ($password !== $confirmation) {
            $errors['password_confirmation'] = 'The password confirmation does not match.';
        }

        if ($errors !== []) {
            View::render('auth/register', [
                'errors' => $errors,
                'old' => ['full_name' => $fullName, 'email' => $email],
            ]);
            return;
        }

        try {
            $userId = User::createWithDefaultCategories($fullName, $email, password_hash($password, PASSWORD_DEFAULT));
            Auth::signIn(['user_id' => $userId, 'full_name' => $fullName, 'email' => $email]);
            flash('success', 'Your MoniTrack account is ready.');
            redirect('/');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23505') {
                View::render('auth/register', [
                    'errors' => ['email' => 'An account with this email address already exists.'],
                    'old' => ['full_name' => $fullName, 'email' => $email],
                ]);
                return;
            }
            throw $exception;
        }
    }

    public function logout(): void
    {
        require_csrf();
        Auth::signOut();
        redirect('/login');
    }
}
