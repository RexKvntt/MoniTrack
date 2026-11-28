<?php
require __DIR__ . '/bootstrap.php';
require_view_authentication();
$activePage = 'dashboard';
require __DIR__ . '/home/index.php';
