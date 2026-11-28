<?php

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
$scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
$basePath = dirname(dirname($scriptPath));
if ($basePath === '.' || $basePath === '/') $basePath = '';
define('APP_BASE_URL', rtrim($basePath, '/'));
date_default_timezone_set('Asia/Manila');

require_once APP_ROOT . '/app/Core/Auth.php';
require_once APP_ROOT . '/app/Models/Dashboard.php';
require_once APP_ROOT . '/app/Models/RecurringExpense.php';
require_once APP_ROOT . '/models/authModel.php';
require_once APP_ROOT . '/models/budgetModel.php';
require_once APP_ROOT . '/models/calendarModel.php';
require_once APP_ROOT . '/models/dashboardModel.php';
require_once APP_ROOT . '/models/recurringExpenseModel.php';
require_once APP_ROOT . '/models/savingsModel.php';
require_once APP_ROOT . '/models/transactionModel.php';
require APP_ROOT . '/app/helpers.php';

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => (APP_BASE_URL !== '' ? APP_BASE_URL : '') . '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() === PHP_SESSION_NONE) session_start();

function require_view_authentication(): array
{
    $user = \App\Core\Auth::user();
    if ($user === null) redirect('/views/login.php');
    return $user;
}

function require_view_post(): void
{
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Method not allowed.');
    }
}
