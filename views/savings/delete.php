<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__DIR__, 2) . '/models/savingsModel.php';
$model = new \App\Models\SavingsModel();
if (!$model->delete(\App\Core\Auth::user()['user_id'])) {
    http_response_code(404);
    require dirname(__DIR__) . '/errors/not_found.php';
    return;
}
flash('success', 'Savings goal and its contribution history deleted.');
redirect('/views/savings.php');
