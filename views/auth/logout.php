<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__DIR__, 2) . '/models/authModel.php';
$model = new \App\Models\AuthModel();
$model->logout();
redirect('/views/login.php');
