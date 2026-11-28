<?php

declare(strict_types=1);

namespace App\Controllers;

require_once dirname(__DIR__) . '/config/Database.php';

use App\Models\Dashboard;
use DateTimeImmutable;
use DateTimeZone;

final class DashboardController extends \Database
{
    public function __construct()
    {
        parent::__construct();
        $this->connect();
    }

    public function dataForUser(int $userId, DateTimeImmutable $today): array
    {
        $monthStart = $today->modify('first day of this month')->setTime(0, 0);
        $nextMonth = $monthStart->modify('+1 month');
        $summaryStatement = $this->conn->prepare(
            "SELECT
                COALESCE(SUM(amount) FILTER (WHERE transaction_type = 'Income'), 0) AS total_income,
                COALESCE(SUM(amount) FILTER (WHERE transaction_type = 'Expense'), 0) AS total_expenses,
                COALESCE(SUM(amount) FILTER (WHERE transaction_type = 'Income'), 0)
                    - COALESCE(SUM(amount) FILTER (WHERE transaction_type = 'Expense'), 0) AS remaining_balance,
                COUNT(*) AS transaction_count
             FROM transactions
             WHERE user_id = :user_id AND transaction_date >= :month_start AND transaction_date < :next_month"
        );
        $summaryStatement->execute([
            'user_id' => $userId,
            'month_start' => $monthStart->format('Y-m-d'),
            'next_month' => $nextMonth->format('Y-m-d'),
        ]);
        $summary = $summaryStatement->fetch();

        $savingsStatement = $this->conn->prepare(
            'SELECT COALESCE(SUM(sc.amount), 0)
             FROM savings_contributions sc
             JOIN savings_goals sg ON sg.goal_id = sc.goal_id AND sg.user_id = sc.user_id
             WHERE sg.user_id = :user_id'
        );
        $savingsStatement->execute(['user_id' => $userId]);
        $totalSavings = (string) $savingsStatement->fetchColumn();

        $budgetStatement = $this->conn->prepare(
            "SELECT b.budget_id, b.budget_amount, b.start_date, b.end_date,
                    c.category_name, COALESCE(SUM(t.amount), 0) AS spent,
                    CASE
                        WHEN b.start_date > :today_status_future THEN 'Upcoming'
                        WHEN b.end_date < :today_status_end THEN 'Ended'
                        ELSE 'Active'
                    END AS budget_status
             FROM budgets b
             JOIN categories c ON c.category_id = b.category_id
                              AND c.user_id = b.user_id AND c.category_type = 'Expense'
             LEFT JOIN transactions t ON t.user_id = b.user_id
                                     AND t.category_id = b.category_id
                                     AND t.transaction_type = 'Expense'
                                     AND t.transaction_date >= b.start_date
                                     AND t.transaction_date <= b.end_date
             WHERE b.user_id = :user_id
             GROUP BY b.budget_id, c.category_name
             ORDER BY CASE
                          WHEN b.start_date <= :today_order_start AND b.end_date >= :today_order_end THEN 0
                          WHEN b.start_date > :today_order_future THEN 1
                          ELSE 2
                      END,
                      b.start_date, b.end_date, c.category_name"
        );
        $budgetStatement->execute([
            'user_id' => $userId,
            'today_status_future' => $today->format('Y-m-d'),
            'today_status_end' => $today->format('Y-m-d'),
            'today_order_start' => $today->format('Y-m-d'),
            'today_order_end' => $today->format('Y-m-d'),
            'today_order_future' => $today->format('Y-m-d'),
        ]);

        $goalStatement = $this->conn->prepare(
            'SELECT sg.goal_id, sg.goal_name, sg.target_amount, sg.target_date,
                    COALESCE(SUM(sc.amount), 0) AS saved_amount
             FROM savings_goals sg
             LEFT JOIN savings_contributions sc ON sc.goal_id = sg.goal_id AND sc.user_id = sg.user_id
             WHERE sg.user_id = :user_id
             GROUP BY sg.goal_id
             ORDER BY sg.target_date NULLS LAST, sg.goal_name'
        );
        $goalStatement->execute(['user_id' => $userId]);

        $recentStatement = $this->conn->prepare(
            'SELECT t.transaction_id, t.transaction_type, t.amount, t.transaction_date,
                    t.description, c.category_name
             FROM transactions t
             JOIN categories c ON c.category_id = t.category_id AND c.user_id = t.user_id
             WHERE t.user_id = :user_id
             ORDER BY t.transaction_date DESC, t.transaction_id DESC LIMIT 5'
        );
        $recentStatement->execute(['user_id' => $userId]);

        return [
            'period_label' => $monthStart->format('F Y'),
            'summary' => $summary,
            'spending_velocity' => Dashboard::calculateSpendingVelocity($summary, $today),
            'total_savings' => $totalSavings,
            'budgets' => $budgetStatement->fetchAll(),
            'goals' => $goalStatement->fetchAll(),
            'recent_transactions' => $recentStatement->fetchAll(),
        ];
    }
}
