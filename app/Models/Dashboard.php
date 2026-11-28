<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

final class Dashboard
{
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
