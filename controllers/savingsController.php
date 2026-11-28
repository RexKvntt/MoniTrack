<?php

declare(strict_types=1);

namespace App\Controllers;

require_once dirname(__DIR__) . '/config/Database.php';

use DateTimeImmutable;
use DateTimeZone;

final class SavingsController extends \Database
{
    public function __construct()
    {
        parent::__construct();
        $this->connect();
    }

    public function listGoalsForUser(int $userId): array
    {
        $statement = $this->conn->prepare(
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

    public function findGoalForUser(int $goalId, int $userId): ?array
    {
        $statement = $this->conn->prepare(
            'SELECT goal_id, goal_name, target_amount, target_date
             FROM savings_goals WHERE goal_id = :goal_id AND user_id = :user_id'
        );
        $statement->execute(['goal_id' => $goalId, 'user_id' => $userId]);
        $goal = $statement->fetch();
        return $goal ?: null;
    }

    public function contributionsForUser(int $userId): array
    {
        $statement = $this->conn->prepare(
            'SELECT sc.contribution_id, sc.goal_id, sc.amount, sc.contribution_date, sg.goal_name
             FROM savings_contributions sc
             JOIN savings_goals sg ON sg.goal_id = sc.goal_id AND sg.user_id = sc.user_id
             WHERE sc.user_id = :user_id
             ORDER BY sc.contribution_date DESC, sc.contribution_id DESC'
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll();
    }

    public function createGoal(int $userId, array $data): int
    {
        $statement = $this->conn->prepare(
            'INSERT INTO savings_goals (user_id, goal_name, target_amount, target_date)
             VALUES (:user_id, :goal_name, :target_amount, :target_date) RETURNING goal_id'
        );
        $statement->execute([
            'user_id' => $userId,
            'goal_name' => $data['goal_name'],
            'target_amount' => $data['target_amount'],
            'target_date' => $data['target_date'] !== '' ? $data['target_date'] : null,
        ]);
        return (int) $statement->fetchColumn();
    }

    public function updateGoalForUser(int $goalId, int $userId, array $data): bool
    {
        $statement = $this->conn->prepare(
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

    public function deleteGoalForUser(int $goalId, int $userId): bool
    {
        $statement = $this->conn->prepare(
            'DELETE FROM savings_goals WHERE goal_id = :goal_id AND user_id = :user_id'
        );
        $statement->execute(['goal_id' => $goalId, 'user_id' => $userId]);
        return $statement->rowCount() > 0;
    }

    public function addContribution(int $goalId, int $userId, string $amount): int
    {
        $contributionDate = (new DateTimeImmutable('today', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
        $statement = $this->conn->prepare(
            'INSERT INTO savings_contributions (goal_id, user_id, amount, contribution_date)
             VALUES (:goal_id, :user_id, :amount, :contribution_date) RETURNING contribution_id'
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
