<?php
require __DIR__ . '/bootstrap.php';
redirect(\App\Core\Auth::check() ? '/views/dashboard.php' : '/views/landing.php');
