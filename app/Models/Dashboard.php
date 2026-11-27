<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DateTimeImmutable;

final class Dashboard
{
    public static function dataForUser(int $userId, DateTimeImmutable $today): array
    {
        $monthStart = $today->modify('first day of this month')->setTime(0, 0);
        $nextMonth = $monthStart->modify('+1 month');
        $pdo = Database::connection();

        $summaryStatement = $pdo->prepare(
            "SELECT
                COALESCE(SUM(amount) FILTER (WHERE transaction_type = 'Income'), 0) AS total_income,
                COALESCE(SUM(amount) FILTER (WHERE transaction_type = 'Expense'), 0) AS total_expenses,
                COALESCE(SUM(amount) FILTER (WHERE transaction_type = 'Income'), 0)
                    - COALESCE(SUM(amount) FILTER (WHERE transaction_type = 'Expense'), 0) AS remaining_balance,
                COUNT(*) AS transaction_count
             FROM transactions
             WHERE user_id = :user_id
               AND transaction_date >= :month_start
               AND transaction_date < :next_month"
        );
        $summaryStatement->execute([
            'user_id' => $userId,
            'month_start' => $monthStart->format('Y-m-d'),
            'next_month' => $nextMonth->format('Y-m-d'),
        ]);
        $summary = $summaryStatement->fetch();
        $savingsStatement = $pdo->prepare(
            'SELECT COALESCE(SUM(sc.amount), 0)
             FROM savings_contributions sc
             JOIN savings_goals sg ON sg.goal_id = sc.goal_id AND sg.user_id = sc.user_id
             WHERE sg.user_id = :user_id'
        );
        $savingsStatement->execute(['user_id' => $userId]);
        $totalSavings = (string) $savingsStatement->fetchColumn();

        $budgetStatement = $pdo->prepare(
            "SELECT b.budget_id, b.budget_amount, b.start_date, b.end_date,
                    c.category_name,
                    COALESCE(SUM(t.amount), 0) AS spent
             FROM budgets b
             JOIN categories c ON c.category_id = b.category_id
                              AND c.user_id = b.user_id
                              AND c.category_type = 'Expense'
             LEFT JOIN transactions t ON t.user_id = b.user_id
                                     AND t.category_id = b.category_id
                                     AND t.transaction_type = 'Expense'
                                     AND t.transaction_date >= b.start_date
                                     AND t.transaction_date <= b.end_date
             WHERE b.user_id = :user_id
               AND b.start_date <= :today_end
               AND b.end_date >= :today_start
             GROUP BY b.budget_id, c.category_name
             ORDER BY b.end_date, c.category_name"
        );
        $budgetStatement->execute([
            'user_id' => $userId,
            'today_end' => $today->format('Y-m-d'),
            'today_start' => $today->format('Y-m-d'),
        ]);
        $budgets = $budgetStatement->fetchAll();

        $goalStatement = $pdo->prepare(
            'SELECT sg.goal_id, sg.goal_name, sg.target_amount, sg.target_date,
                    COALESCE(SUM(sc.amount), 0) AS saved_amount
             FROM savings_goals sg
             LEFT JOIN savings_contributions sc ON sc.goal_id = sg.goal_id AND sc.user_id = sg.user_id
             WHERE sg.user_id = :user_id
             GROUP BY sg.goal_id
             ORDER BY sg.target_date NULLS LAST, sg.goal_name'
        );
        $goalStatement->execute(['user_id' => $userId]);
        $goals = $goalStatement->fetchAll();

        $recentStatement = $pdo->prepare(
            'SELECT t.transaction_id, t.transaction_type, t.amount, t.transaction_date,
                    t.description, c.category_name
             FROM transactions t
             JOIN categories c ON c.category_id = t.category_id AND c.user_id = t.user_id
             WHERE t.user_id = :user_id
             ORDER BY t.transaction_date DESC, t.transaction_id DESC
             LIMIT 5'
        );
        $recentStatement->execute(['user_id' => $userId]);

        return [
            'period_label' => $monthStart->format('F Y'),
            'summary' => $summary,
            'spending_velocity' => self::calculateSpendingVelocity($summary, $today),
            'total_savings' => $totalSavings,
            'budgets' => $budgets,
            'goals' => $goals,
            'recent_transactions' => $recentStatement->fetchAll(),
        ];
    }

    public static function calculateSpendingVelocity(array $summary, DateTimeImmutable $today): array
    {
        $income = (float) ($summary['total_income'] ?? 0);
        $expenses = (float) ($summary['total_expenses'] ?? 0);
        $remainingBalance = (float) ($summary['remaining_balance'] ?? ($income - $expenses));
        $elapsedDays = max(1, (int) $today->format('j'));
        $daysInMonth = (int) $today->format('t');
        $remainingDays = max(0, $daysInMonth - $elapsedDays);
        $averageDailySpending = $expenses > 0 ? $expenses / $elapsedDays : 0.0;
        $recommendedDailySpending = null;
        $projectedMonthEndBalance = null;
        $daysUntilExhaustion = null;
        $estimatedExhaustionDate = null;

        if ($income <= 0) {
            $status = 'no_income';
            $statusLabel = 'Income needed';
            $message = 'There is no income recorded for this month, so an available-income forecast cannot be calculated reliably.';
        } elseif ($expenses <= 0) {
            $status = 'no_spending';
            $statusLabel = 'No spending history';
            $message = 'No expenses are recorded this month yet, so there is not enough spending history for a reliable forecast.';
        } else {
            $projectedMonthEndBalance = $income - ($averageDailySpending * $daysInMonth);
            $recommendedDailySpending = $remainingDays > 0
                ? max(0.0, $remainingBalance / $remainingDays)
                : 0.0;

            if ($remainingBalance <= 0) {
                $status = 'critical';
                $statusLabel = 'Critical';
                $message = 'Your recorded monthly available balance has already been exhausted. Review your expenses and adjust your spending.';
            } else {
                $daysUntilExhaustion = $remainingBalance / $averageDailySpending;
                $estimatedDays = (int) ceil($daysUntilExhaustion);
                if ($daysUntilExhaustion <= $remainingDays) {
                    $estimatedExhaustionDate = $today->modify('+' . $estimatedDays . ' days')->format('Y-m-d');
                }

                if ($daysUntilExhaustion <= min(7, $remainingDays)) {
                    $status = 'critical';
                    $statusLabel = 'Critical';
                    $message = 'Your recorded monthly available balance may run out very soon. Review your expenses and adjust your spending.';
                } elseif ($projectedMonthEndBalance < 0) {
                    $status = 'warning';
                    $statusLabel = 'Warning';
                    $message = 'Your current spending pace may exhaust your recorded available funds by ' . $today->modify('+' . $estimatedDays . ' days')->format('F j') . '. Consider reducing your daily expenses to stay within your monthly income.';
                } else {
                    $status = 'on_track';
                    $statusLabel = 'You\'re On Track';
                    $message = 'At the current recorded pace, your projected month-end balance is non-negative.';
                }
            }
        }

        return [
            'status' => $status,
            'status_label' => $statusLabel,
            'message' => $message,
            'total_income' => $income,
            'total_expenses' => $expenses,
            'average_daily_spending' => $averageDailySpending,
            'recommended_daily_spending' => $recommendedDailySpending,
            'daily_spending_reduction' => $recommendedDailySpending === null
                ? null
                : max(0.0, $averageDailySpending - $recommendedDailySpending),
            'remaining_balance' => $remainingBalance,
            'projected_month_end_balance' => $projectedMonthEndBalance,
            'days_until_exhaustion' => $daysUntilExhaustion,
            'estimated_exhaustion_date' => $estimatedExhaustionDate,
            'elapsed_days' => $elapsedDays,
            'remaining_days' => $remainingDays,
            'days_in_month' => $daysInMonth,
            'expense_progress_percent' => $income > 0 ? min(100.0, ($expenses / $income) * 100) : 0.0,
        ];
    }
}
