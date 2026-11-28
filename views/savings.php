<?php
require __DIR__ . '/bootstrap.php';
require_view_authentication();
$activePage = 'savings';
require __DIR__ . '/savings/index.php';
