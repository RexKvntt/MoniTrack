<?php
require __DIR__ . '/bootstrap.php';
require_view_authentication();
$formMode = 'create';
require __DIR__ . '/calendar/reminder_form.php';
