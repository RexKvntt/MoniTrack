<?php
require __DIR__ . '/bootstrap.php';
require_view_authentication();
$activePage = 'calendar';
require __DIR__ . '/calendar/index.php';
