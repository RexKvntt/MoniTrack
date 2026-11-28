<?php
require __DIR__ . '/bootstrap.php';
require_view_authentication();
$activePage = 'budgets';
require __DIR__ . '/budgets/index.php';
