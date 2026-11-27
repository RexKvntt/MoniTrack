<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DateTimeImmutable;
use DateTimeZone;

final class SavingsGoal
{
    public static function listForUser(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT sg.goal_id, sg.goal_name, sg.target_amount, sg.target_date,
                    COALESCE(SUM(sc.amount), 0) AS saved_amount
             FROM savings_goals sg
             LEFT JOIN savings_contributions sc ON sc.goal_id = sg.goal_id AND sc.user_id = sg.user_id
             WHERE sg.user_id = :user_id
             GROUP BY sg.goal_id
             ORDER BY sg.target_date NULLS LAST, sg.goal_name'
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll();
    }

    public static function findForUser(int $goalId, int $userId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT goal_id, goal_name, target_amount, target_date
             FROM savings_goals WHERE goal_id = :goal_id AND user_id = :user_id'
        );
        $statement->execute(['goal_id' => $goalId, 'user_id' => $userId]);
        $goal = $statement->fetch();
        return $goal ?: null;
    }

    public static function contributionsForUser(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT sc.contribution_id, sc.goal_id, sc.amount, sc.contribution_date, sg.goal_name
             FROM savings_contributions sc
             JOIN savings_goals sg ON sg.goal_id = sc.goal_id AND sg.user_id = sc.user_id
             WHERE sc.user_id = :user_id
             ORDER BY sc.contribution_date DESC, sc.contribution_id DESC'
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll();
    }

    public static function create(int $userId, array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO savings_goals (user_id, goal_name, target_amount, target_date)
             VALUES (:user_id, :goal_name, :target_amount, :target_date)
             RETURNING goal_id'
        );
        $statement->execute([
            'user_id' => $userId,
            'goal_name' => $data['goal_name'],
            'target_amount' => $data['target_amount'],
            'target_date' => $data['target_date'] !== '' ? $data['target_date'] : null,
        ]);
        return (int) $statement->fetchColumn();
    }

    public static function updateForUser(int $goalId, int $userId, array $data): bool
    {
        $statement = Database::connection()->prepare(
            'UPDATE savings_goals SET goal_name = :goal_name, target_amount = :target_amount, target_date = :target_date
             WHERE goal_id = :goal_id AND user_id = :user_id'
        );
        $statement->execute([
            'goal_name' => $data['goal_name'],
            'target_amount' => $data['target_amount'],
            'target_date' => $data['target_date'] !== '' ? $data['target_date'] : null,
            'goal_id' => $goalId,
            'user_id' => $userId,
        ]);
        return $statement->rowCount() > 0;
    }

    public static function deleteForUser(int $goalId, int $userId): bool
    {
        $statement = Database::connection()->prepare(
            'DELETE FROM savings_goals WHERE goal_id = :goal_id AND user_id = :user_id'
        );
        $statement->execute(['goal_id' => $goalId, 'user_id' => $userId]);
        return $statement->rowCount() > 0;
    }

    public static function addContribution(int $goalId, int $userId, string $amount): int
    {
        $contributionDate = (new DateTimeImmutable('today', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
        $statement = Database::connection()->prepare(
            'INSERT INTO savings_contributions (goal_id, user_id, amount, contribution_date)
             VALUES (:goal_id, :user_id, :amount, :contribution_date)
             RETURNING contribution_id'
        );
        $statement->execute([
            'goal_id' => $goalId,
            'user_id' => $userId,
            'amount' => $amount,
            'contribution_date' => $contributionDate,
        ]);
        return (int) $statement->fetchColumn();
    }
}
