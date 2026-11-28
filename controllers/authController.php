<?php

declare(strict_types=1);

namespace App\Controllers;

require_once dirname(__DIR__) . '/config/Database.php';


final class AuthController extends \Database
{
    public function __construct()
    {
        parent::__construct();
        $this->connect();
    }

    public function findUserByEmail(string $email): ?array
    {
        $statement = $this->conn->prepare(
            'SELECT user_id, full_name, email, password FROM users WHERE email = :email'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public function rehashPasswordIfNeeded(int $userId, string $currentHash, string $password): void
    {
        $algorithm = password_hash_algorithm();
        $options = password_hash_options();
        if (!password_needs_rehash($currentHash, $algorithm, $options)) return;
        $statement = $this->conn->prepare('UPDATE users SET password = :password WHERE user_id = :id');
        $statement->execute(['password' => password_hash($password, $algorithm, $options), 'id' => $userId]);
    }

    public function createUserWithDefaultCategories(string $fullName, string $email, string $passwordHash): int
    {
        $this->conn->beginTransaction();
        try {
            $statement = $this->conn->prepare(
                'INSERT INTO users (full_name, email, password) VALUES (:full_name, :email, :password) RETURNING user_id'
            );
            $statement->execute([
                'full_name' => $fullName,
                'email' => $email,
                'password' => $passwordHash,
            ]);
            $userId = (int) $statement->fetchColumn();

            $categoryStatement = $this->conn->prepare(
                'INSERT INTO categories (user_id, category_name, category_type) VALUES (:user_id, :category_name, :category_type)'
            );
            $defaults = [
                'Income' => ['Salary', 'Allowance', 'Freelance', 'Business', 'Other Income'],
                'Expense' => ['Food', 'Transportation', 'Education', 'Bills', 'Shopping', 'Entertainment', 'Healthcare', 'Other Expenses'],
            ];
            foreach ($defaults as $type => $names) {
                foreach ($names as $name) {
                    $categoryStatement->execute([
                        'user_id' => $userId,
                        'category_name' => $name,
                        'category_type' => $type,
                    ]);
                }
            }

            $this->conn->commit();
            return $userId;
        } catch (\Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }
}
