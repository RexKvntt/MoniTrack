<?php

declare(strict_types=1);

namespace App\Models;

require_once dirname(__DIR__) . '/controllers/recurringExpenseController.php';

use App\Controllers\RecurringExpenseController;

final class RecurringExpenseModel
{
    private RecurringExpenseController $controller;

    public function __construct(?RecurringExpenseController $controller = null) { $this->controller = $controller ?? new RecurringExpenseController(); }

    public function forTransaction(int $transactionId, int $userId): ?array { return $this->controller->findForTransaction($transactionId, $userId); }
    public function save(int $transactionId, int $userId, array $data): void { $this->controller->saveForTransaction($transactionId, $userId, $data); }
    public function remove(int $transactionId, int $userId): bool { return $this->controller->deleteForTransaction($transactionId, $userId); }
    public function schedulesForRange(int $userId, string $start, string $end): array { return $this->controller->activeSchedulesForRange($userId, $start, $end); }
}
