<?php
require __DIR__ . '/bootstrap.php';
if (\App\Core\Auth::check()) redirect('/views/dashboard.php');
require __DIR__ . '/auth/register.php';
