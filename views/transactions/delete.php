<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__DIR__, 2) . '/models/transactionModel.php';
$model = new \App\Models\TransactionModel();
if (!$model->delete(\App\Core\Auth::user()['user_id'])) {
    http_response_code(404);
    require dirname(__DIR__) . '/errors/not_found.php';
    return;
}
flash('success', 'Transaction deleted.');
redirect('/views/transactions.php');
