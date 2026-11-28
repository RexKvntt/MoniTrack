<?php

declare(strict_types=1);

namespace App\Models;

require_once dirname(__DIR__) . '/controllers/savingsController.php';

use App\Controllers\SavingsController;
use DateTimeImmutable;
use DateTimeZone;

final class SavingsModel
{
    private SavingsController $controller;

    public function __construct(?SavingsController $controller = null) { $this->controller = $controller ?? new SavingsController(); }

    public function listing(int $userId): array { return ['goals'=>$this->controller->listGoalsForUser($userId),'contributions'=>$this->controller->contributionsForUser($userId)]; }
    public function form(int $userId, ?int $goalId = null): ?array
    {
        $goal = $goalId === null ? null : $this->controller->findGoalForUser($goalId, $userId);
        if ($goalId !== null && $goal === null) return null;
        return ['goal'=>$goal,'values'=>$goal ?? [],'errors'=>[]];
    }
    public function contributionForm(int $userId, int $goalId): ?array
    {
        $goal = $this->controller->findGoalForUser($goalId, $userId);
        return $goal === null ? null : ['goal'=>$goal,'values'=>[],'errors'=>[]];
    }
    public function editForm(int $userId): ?array
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        return $id === false || $id === null ? null : $this->form($userId, (int)$id);
    }
    public function contributionFormFromRequest(int $userId): ?array
    {
        $id = filter_var($_GET['goal_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        return $id === false || $id === null ? null : $this->contributionForm($userId, (int)$id);
    }
    public function save(int $userId, bool $update = false): array
    {
        require_csrf();
        $data = ['goal_name'=>trim((string)($_POST['goal_name'] ?? '')),'target_amount'=>trim((string)($_POST['target_amount'] ?? '')),'target_date'=>trim((string)($_POST['target_date'] ?? ''))];
        $id = $update ? filter_var($_POST['goal_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) : null;
        $existing = $update && $id ? $this->controller->findGoalForUser((int)$id, $userId) : null;
        if ($update && ($id === false || $id === null || $existing === null)) return ['not_found'=>true];
        $errors = [];
        if ($data['goal_name'] === '' || mb_strlen($data['goal_name']) > 150) $errors['goal_name'] = 'Enter a goal name of up to 150 characters.';
        if (!valid_money_amount($data['target_amount'])) $errors['target_amount'] = 'Enter a target amount greater than zero, with up to 2 decimal places.';
        if ($data['target_date'] !== '' && !valid_date($data['target_date'])) $errors['target_date'] = 'Enter a valid target date.';
        if ($errors !== []) return ['invalid'=>true,'goal'=>$existing,'values'=>$data,'errors'=>$errors];
        if ($update) $this->controller->updateGoalForUser((int)$id, $userId, $data);
        else $this->controller->createGoal($userId, $data);
        return ['success'=>$update ? 'Savings goal updated.' : 'Savings goal created.'];
    }
    public function delete(int $userId): bool
    {
        require_csrf();
        $id = filter_var($_POST['goal_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        return $id !== false && $id !== null && $this->controller->deleteGoalForUser((int)$id, $userId);
    }
    public function contribute(int $userId): array
    {
        require_csrf();
        $id = filter_var($_POST['goal_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $goal = $id === false || $id === null ? null : $this->controller->findGoalForUser((int)$id, $userId);
        if ($goal === null) return ['not_found'=>true];
        $values = ['amount'=>trim((string)($_POST['amount'] ?? ''))];
        if (!valid_money_amount($values['amount'])) return ['invalid'=>true,'goal'=>$goal,'values'=>$values,'errors'=>['amount'=>'Enter a contribution greater than zero, with up to 2 decimal places.']];
        $this->controller->addContribution((int)$id, $userId, $values['amount']);
        return ['success'=>'Savings contribution recorded.'];
    }
}
