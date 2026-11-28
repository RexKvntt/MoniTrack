<?php
require __DIR__ . '/bootstrap.php';
require_view_authentication();
$activePage = 'transactions';
require __DIR__ . '/transactions/index.php';
