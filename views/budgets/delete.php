<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__DIR__, 2) . '/models/budgetModel.php';
$model = new \App\Models\BudgetModel();
if (!$model->delete(\App\Core\Auth::user()['user_id'])) {
    http_response_code(404);
    require dirname(__DIR__) . '/errors/not_found.php';
    return;
}
flash('success', 'Budget deleted.');
redirect('/views/budgets.php');
