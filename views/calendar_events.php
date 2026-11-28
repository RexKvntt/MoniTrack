<?php
require __DIR__ . '/bootstrap.php';
require_view_authentication();
$data = (new \App\Models\CalendarModel())->eventsFromRequest(\App\Core\Auth::user()['user_id']);
http_response_code($data['status'] ?? 200);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$payload = isset($data['error']) ? ['error' => $data['error']] : $data;
echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
