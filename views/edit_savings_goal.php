<?php
require __DIR__ . '/bootstrap.php';
require_view_authentication();
$formMode = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
    ? (isset($_POST['goal_id']) ? 'edit' : 'create')
    : (isset($_GET['id']) ? 'edit' : 'create');
require __DIR__ . '/savings/form.php';
