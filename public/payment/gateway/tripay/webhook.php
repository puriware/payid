<?php
define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);

require_once(__DIR__ . '/../../../config.php');

$raw = file_get_contents('php://input') ?: '';
$signature = $_SERVER['HTTP_X_CALLBACK_SIGNATURE'] ?? '';

$result = \paygw_tripay\helper::handle_webhook($raw, $signature);
http_response_code($result['httpcode']);
header('Content-Type: application/json');
echo json_encode(['success' => ($result['httpcode'] === 200), 'message' => $result['message']]);
