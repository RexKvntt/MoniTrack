<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class User
{
    public static function findByEmail(string $email): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT user_id, full_name, email, password FROM users WHERE email = :email'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public static function createWithDefaultCategories(string $fullName, string $email, string $passwordHash): int
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $statement = $pdo->prepare(
                'INSERT INTO users (full_name, email, password) VALUES (:full_name, :email, :password) RETURNING user_id'
            );
            $statement->execute([
                'full_name' => $fullName,
                'email' => $email,
                'password' => $passwordHash,
            ]);
            $userId = (int) $statement->fetchColumn();

            $categoryStatement = $pdo->prepare(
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

            $pdo->commit();
            return $userId;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }
}
