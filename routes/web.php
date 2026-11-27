<?php

use App\Controllers\AuthController;
use App\Controllers\BudgetController;
use App\Controllers\CalendarController;
use App\Controllers\HomeController;
use App\Controllers\SavingsController;
use App\Controllers\TransactionController;

return [
    'GET' => [
        '/' => [HomeController::class, 'index'],
        '/login' => [AuthController::class, 'showLogin'],
        '/register' => [AuthController::class, 'showRegistration'],
        '/transactions' => [TransactionController::class, 'index'],
        '/transactions/create' => [TransactionController::class, 'create'],
        '/transactions/edit' => [TransactionController::class, 'edit'],
        '/budgets' => [BudgetController::class, 'index'],
        '/budgets/create' => [BudgetController::class, 'create'],
        '/budgets/edit' => [BudgetController::class, 'edit'],
        '/savings' => [SavingsController::class, 'index'],
        '/savings/create' => [SavingsController::class, 'create'],
        '/savings/edit' => [SavingsController::class, 'edit'],
        '/savings/contribute' => [SavingsController::class, 'showContributionForm'],
        '/calendar' => [CalendarController::class, 'index'],
        '/calendar/events' => [CalendarController::class, 'events'],
        '/calendar/reminders/create' => [CalendarController::class, 'createReminder'],
        '/calendar/reminders/edit' => [CalendarController::class, 'editReminder'],
    ],
    'POST' => [
        '/login' => [AuthController::class, 'login'],
        '/register' => [AuthController::class, 'register'],
        '/logout' => [AuthController::class, 'logout'],
        '/transactions/store' => [TransactionController::class, 'store'],
        '/transactions/update' => [TransactionController::class, 'update'],
        '/transactions/delete' => [TransactionController::class, 'delete'],
        '/budgets/store' => [BudgetController::class, 'store'],
        '/budgets/update' => [BudgetController::class, 'update'],
        '/budgets/delete' => [BudgetController::class, 'delete'],
        '/savings/store' => [SavingsController::class, 'store'],
        '/savings/update' => [SavingsController::class, 'update'],
        '/savings/delete' => [SavingsController::class, 'delete'],
        '/savings/contribute' => [SavingsController::class, 'contribute'],
        '/calendar/reminders/store' => [CalendarController::class, 'storeReminder'],
        '/calendar/reminders/update' => [CalendarController::class, 'updateReminder'],
        '/calendar/reminders/delete' => [CalendarController::class, 'deleteReminder'],
    ],
];
