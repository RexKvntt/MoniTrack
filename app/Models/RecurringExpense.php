<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DateTimeImmutable;
use DateTimeZone;

final class RecurringExpense
{
    public const FREQUENCIES = ['Daily', 'Weekly', 'Monthly', 'Yearly'];

    public static function findForTransaction(int $transactionId, int $userId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT recurring_expense_id, user_id, source_transaction_id, frequency,
                    interval_count, next_due_date, end_date, is_active
             FROM recurring_expenses
             WHERE source_transaction_id = :transaction_id AND user_id = :user_id'
        );
        $statement->execute(['transaction_id' => $transactionId, 'user_id' => $userId]);
        $schedule = $statement->fetch();
        return $schedule ?: null;
    }

    public static function saveForTransaction(int $transactionId, int $userId, array $data): void
    {
        $existing = self::findForTransaction($transactionId, $userId);
        if ($existing !== null) {
            $statement = Database::connection()->prepare(
                'UPDATE recurring_expenses
                 SET frequency = :frequency, interval_count = :interval_count,
                     next_due_date = :next_due_date, end_date = :end_date, is_active = :is_active
                 WHERE recurring_expense_id = :recurring_expense_id
                   AND source_transaction_id = :transaction_id AND user_id = :user_id'
            );
            $statement->execute([
                'frequency' => $data['frequency'],
                'interval_count' => $data['interval_count'],
                'next_due_date' => $data['next_due_date'],
                'end_date' => $data['end_date'] !== '' ? $data['end_date'] : null,
                'is_active' => $data['recurring_active'] ? 'true' : 'false',
                'recurring_expense_id' => $existing['recurring_expense_id'],
                'transaction_id' => $transactionId,
                'user_id' => $userId,
            ]);
            return;
        }

        $statement = Database::connection()->prepare(
            'INSERT INTO recurring_expenses
                (user_id, source_transaction_id, frequency, interval_count, next_due_date, end_date, is_active)
             VALUES (:user_id, :transaction_id, :frequency, :interval_count, :next_due_date, :end_date, :is_active)'
        );
        $statement->execute([
            'user_id' => $userId,
            'transaction_id' => $transactionId,
            'frequency' => $data['frequency'],
            'interval_count' => $data['interval_count'],
            'next_due_date' => $data['next_due_date'],
            'end_date' => $data['end_date'] !== '' ? $data['end_date'] : null,
            'is_active' => $data['recurring_active'] ? 'true' : 'false',
        ]);
    }

    public static function deleteForTransaction(int $transactionId, int $userId): bool
    {
        $statement = Database::connection()->prepare(
            'DELETE FROM recurring_expenses
             WHERE source_transaction_id = :transaction_id AND user_id = :user_id'
        );
        $statement->execute(['transaction_id' => $transactionId, 'user_id' => $userId]);
        return $statement->rowCount() > 0;
    }

    public static function isActive(mixed $value): bool
    {
        return in_array($value, [true, 1, '1', 't', 'true'], true);
    }

    public static function frequencyLabel(string $frequency, int $intervalCount): string
    {
        if ($intervalCount === 1) {
            return $frequency;
        }

        $unit = match ($frequency) {
            'Daily' => 'days',
            'Weekly' => 'weeks',
            'Monthly' => 'months',
            'Yearly' => 'years',
            default => strtolower($frequency),
        };
        return 'Every ' . $intervalCount . ' ' . $unit;
    }

    public static function occurrenceDatesBetween(
        string $frequency,
        int $intervalCount,
        string $nextDueDate,
        ?string $endDate,
        bool $isActive,
        string $rangeStart,
        string $rangeEnd
    ): array {
        if (!$isActive || !in_array($frequency, self::FREQUENCIES, true) || $intervalCount < 1) {
            return [];
        }

        $timezone = new DateTimeZone('Asia/Manila');
        $due = DateTimeImmutable::createFromFormat('!Y-m-d', $nextDueDate, $timezone);
        $start = DateTimeImmutable::createFromFormat('!Y-m-d', $rangeStart, $timezone);
        $end = DateTimeImmutable::createFromFormat('!Y-m-d', $rangeEnd, $timezone);
        $scheduleEnd = $endDate !== null && $endDate !== ''
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $endDate, $timezone)
            : null;
        if ($due === false || $start === false || $end === false || $end <= $start
            || ($scheduleEnd === false) || $due >= $end || ($scheduleEnd !== null && $scheduleEnd < $start)) {
            return [];
        }

        if ($frequency === 'Daily' || $frequency === 'Weekly') {
            $stepDays = $intervalCount * ($frequency === 'Weekly' ? 7 : 1);
            $daySpan = (int) $due->diff($end)->format('%a');
            $elapsedDays = $due < $start ? (int) $due->diff($start)->format('%a') : 0;
            $index = intdiv($elapsedDays + $stepDays - 1, $stepDays);
        } else {
            $stepMonths = $intervalCount * ($frequency === 'Yearly' ? 12 : 1);
            $monthSpan = (((int) $end->format('Y') - (int) $due->format('Y')) * 12)
                + ((int) $end->format('n') - (int) $due->format('n'));
            $elapsedMonths = max(0, (((int) $start->format('Y') - (int) $due->format('Y')) * 12)
                + ((int) $start->format('n') - (int) $due->format('n')));
            $index = intdiv($elapsedMonths + $stepMonths - 1, $stepMonths);
        }

        $occurrences = [];
        for (; ; $index++) {
            if ($frequency === 'Daily' || $frequency === 'Weekly') {
                $offset = $index * $stepDays;
                if ($offset >= $daySpan) break;
                $occurrence = $due->modify('+' . $offset . ' days');
            } else {
                $offset = $index * $stepMonths;
                if ($offset >= $monthSpan) break;
                $occurrence = self::addMonthsFromAnchor($due, $offset);
            }

            if ($occurrence < $start) continue;
            if ($occurrence >= $end || ($scheduleEnd !== null && $occurrence > $scheduleEnd)) break;
            $occurrences[] = $occurrence->format('Y-m-d');
        }

        return $occurrences;
    }

    public static function projectCosts(
        float $amount,
        string $frequency,
        int $intervalCount,
        string $nextDueDate,
        ?string $endDate,
        bool $isActive = true
    ): array {
        if (!$isActive || !in_array($frequency, self::FREQUENCIES, true) || $intervalCount < 1) {
            return ['twelve_month_count' => 0, 'twelve_month_total' => 0.0, 'five_year_count' => 0, 'five_year_total' => 0.0];
        }

        $timezone = new DateTimeZone('Asia/Manila');
        $start = DateTimeImmutable::createFromFormat('!Y-m-d', $nextDueDate, $timezone);
        if ($start === false || $start->format('Y-m-d') !== $nextDueDate) {
            return ['twelve_month_count' => 0, 'twelve_month_total' => 0.0, 'five_year_count' => 0, 'five_year_total' => 0.0];
        }

        $end = $endDate !== null && $endDate !== ''
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $endDate, $timezone)
            : null;
        $twelveMonthHorizon = self::horizonEnd($start, $frequency, 1);
        $fiveYearHorizon = self::horizonEnd($start, $frequency, 5);
        $twelveMonthCount = self::countOccurrences($start, $frequency, $intervalCount, $twelveMonthHorizon, $end);
        $fiveYearCount = self::countOccurrences($start, $frequency, $intervalCount, $fiveYearHorizon, $end);

        return [
            'twelve_month_count' => $twelveMonthCount,
            'twelve_month_total' => round($amount * $twelveMonthCount, 2),
            'five_year_count' => $fiveYearCount,
            'five_year_total' => round($amount * $fiveYearCount, 2),
        ];
    }

    private static function horizonEnd(DateTimeImmutable $start, string $frequency, int $years): DateTimeImmutable
    {
        return match ($frequency) {
            'Daily' => $start->modify('+' . (365 * $years) . ' days'),
            'Weekly' => $start->modify('+' . (364 * $years) . ' days'),
            'Monthly', 'Yearly' => self::addMonthsFromAnchor($start, 12 * $years),
        };
    }

    private static function countOccurrences(
        DateTimeImmutable $start,
        string $frequency,
        int $intervalCount,
        DateTimeImmutable $horizonEnd,
        ?DateTimeImmutable $endDate
    ): int {
        if ($start >= $horizonEnd || ($endDate !== null && $start > $endDate)) {
            return 0;
        }

        $daySpan = (int) $start->diff($horizonEnd)->format('%a');
        $monthSpan = (((int) $horizonEnd->format('Y') - (int) $start->format('Y')) * 12)
            + ((int) $horizonEnd->format('n') - (int) $start->format('n'));
        $count = 0;
        for ($index = 0; ; $index++) {
            if ($frequency === 'Daily') {
                $offset = $index * $intervalCount;
                if ($offset >= $daySpan) return $count;
                $occurrence = $start->modify('+' . $offset . ' days');
            } elseif ($frequency === 'Weekly') {
                $offset = $index * $intervalCount * 7;
                if ($offset >= $daySpan) return $count;
                $occurrence = $start->modify('+' . $offset . ' days');
            } elseif ($frequency === 'Monthly') {
                $offset = $index * $intervalCount;
                if ($offset >= $monthSpan) return $count;
                $occurrence = self::addMonthsFromAnchor($start, $offset);
            } else {
                $offset = $index * $intervalCount * 12;
                if ($offset >= $monthSpan) return $count;
                $occurrence = self::addMonthsFromAnchor($start, $offset);
            }

            if ($occurrence >= $horizonEnd || ($endDate !== null && $occurrence > $endDate)) {
                return $count;
            }
            $count++;
        }
    }

    private static function addMonthsFromAnchor(DateTimeImmutable $anchor, int $months): DateTimeImmutable
    {
        $anchorDay = (int) $anchor->format('j');
        $isEndOfMonth = $anchorDay === (int) $anchor->format('t');
        $targetMonth = $anchor->modify('first day of this month')->modify('+' . $months . ' months');
        $targetDay = $isEndOfMonth
            ? (int) $targetMonth->format('t')
            : min($anchorDay, (int) $targetMonth->format('t'));

        return $targetMonth->setDate(
            (int) $targetMonth->format('Y'),
            (int) $targetMonth->format('n'),
            $targetDay
        );
    }
}
