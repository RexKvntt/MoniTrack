<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\SavingsGoal;

final class SavingsController
{
    public function index(): void
    {
        $this->requireAuthentication();
        $userId = Auth::user()['user_id'];
        View::render('savings/index', [
            'goals' => SavingsGoal::listForUser($userId),
            'contributions' => SavingsGoal::contributionsForUser($userId),
            'message' => flash('success'),
        ]);
    }

    public function create(): void
    {
        $this->requireAuthentication();
        $this->showGoalForm(null, [], []);
    }

    public function store(): void
    {
        $this->requireAuthentication();
        require_csrf();
        $data = $this->goalInputData();
        $errors = $this->validateGoal($data);
        if ($errors !== []) {
            $this->showGoalForm(null, $data, $errors);
            return;
        }

        SavingsGoal::create(Auth::user()['user_id'], $data);
        flash('success', 'Savings goal created.');
        redirect('/savings');
    }

    public function edit(): void
    {
        $this->requireAuthentication();
        $goal = SavingsGoal::findForUser((int) ($_GET['id'] ?? 0), Auth::user()['user_id']);
        if ($goal === null) {
            $this->notFound();
        }
        $this->showGoalForm($goal, $goal, []);
    }

    public function update(): void
    {
        $this->requireAuthentication();
        require_csrf();
        $userId = Auth::user()['user_id'];
        $goalId = filter_var($_POST['goal_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($goalId === false || $goalId === null) {
            $this->notFound();
        }
        $existing = SavingsGoal::findForUser((int) $goalId, $userId);
        if ($existing === null) {
            $this->notFound();
        }

        $data = $this->goalInputData();
        $errors = $this->validateGoal($data);
        if ($errors !== []) {
            $data['goal_id'] = (int) $goalId;
            $this->showGoalForm($existing, $data, $errors);
            return;
        }

        SavingsGoal::updateForUser((int) $goalId, $userId, $data);
        flash('success', 'Savings goal updated.');
        redirect('/savings');
    }

    public function delete(): void
    {
        $this->requireAuthentication();
        require_csrf();
        $goalId = filter_var($_POST['goal_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($goalId === false || $goalId === null || !SavingsGoal::deleteForUser((int) $goalId, Auth::user()['user_id'])) {
            $this->notFound();
        }
        flash('success', 'Savings goal and its contribution history deleted.');
        redirect('/savings');
    }

    public function showContributionForm(): void
    {
        $this->requireAuthentication();
        $goal = SavingsGoal::findForUser((int) ($_GET['goal_id'] ?? 0), Auth::user()['user_id']);
        if ($goal === null) {
            $this->notFound();
        }
        $this->showContribution($goal, [], []);
    }

    public function contribute(): void
    {
        $this->requireAuthentication();
        require_csrf();
        $userId = Auth::user()['user_id'];
        $goalId = filter_var($_POST['goal_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($goalId === false || $goalId === null) {
            $this->notFound();
        }
        $goal = SavingsGoal::findForUser((int) $goalId, $userId);
        if ($goal === null) {
            $this->notFound();
        }

        $data = [
            'amount' => trim((string) ($_POST['amount'] ?? '')),
        ];
        $errors = [];
        if (!valid_money_amount($data['amount'])) {
            $errors['amount'] = 'Enter a contribution greater than zero, with up to 2 decimal places.';
        }
        if ($errors !== []) {
            $this->showContribution($goal, $data, $errors);
            return;
        }

        SavingsGoal::addContribution((int) $goalId, $userId, $data['amount']);
        flash('success', 'Savings contribution recorded.');
        redirect('/savings');
    }

    private function goalInputData(): array
    {
        return [
            'goal_name' => trim((string) ($_POST['goal_name'] ?? '')),
            'target_amount' => trim((string) ($_POST['target_amount'] ?? '')),
            'target_date' => trim((string) ($_POST['target_date'] ?? '')),
        ];
    }

    private function validateGoal(array $data): array
    {
        $errors = [];
        if ($data['goal_name'] === '' || mb_strlen($data['goal_name']) > 150) {
            $errors['goal_name'] = 'Enter a goal name of up to 150 characters.';
        }
        if (!valid_money_amount($data['target_amount'])) {
            $errors['target_amount'] = 'Enter a target amount greater than zero, with up to 2 decimal places.';
        }
        if ($data['target_date'] !== '' && !valid_date($data['target_date'])) {
            $errors['target_date'] = 'Enter a valid target date.';
        }
        return $errors;
    }

    private function showGoalForm(?array $goal, array $values, array $errors): void
    {
        View::render('savings/form', ['goal' => $goal, 'values' => $values, 'errors' => $errors]);
    }

    private function showContribution(array $goal, array $values, array $errors): void
    {
        View::render('savings/contribute', ['goal' => $goal, 'values' => $values, 'errors' => $errors]);
    }

    private function requireAuthentication(): void
    {
        if (!Auth::check()) {
            redirect('/login');
        }
    }

    private function notFound(): never
    {
        http_response_code(404);
        View::render('errors/not_found');
        exit;
    }
}
