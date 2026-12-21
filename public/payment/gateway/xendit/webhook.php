<?php
define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);

require_once(__DIR__ . '/../../../config.php');

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
$token = $_SERVER['HTTP_X_CALLBACK_TOKEN'] ?? '';

if (!is_array($data)) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid JSON payload']);
    exit;
}

$result = \paygw_xendit\helper::handle_webhook($data, $token);
http_response_code($result['httpcode']);
header('Content-Type: application/json');
echo json_encode(['status' => $result['message']]);
