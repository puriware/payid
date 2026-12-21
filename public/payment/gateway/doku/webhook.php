<?php
define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);

require_once(__DIR__ . '/../../../config.php');

$raw = file_get_contents('php://input') ?: '';
$headers = [
    'client-id' => $_SERVER['HTTP_CLIENT_ID'] ?? '',
    'request-id' => $_SERVER['HTTP_REQUEST_ID'] ?? '',
    'request-timestamp' => $_SERVER['HTTP_REQUEST_TIMESTAMP'] ?? '',
    'signature' => $_SERVER['HTTP_SIGNATURE'] ?? '',
];
$requesttarget = parse_url($_SERVER['REQUEST_URI'] ?? '/payment/gateway/doku/webhook.php', PHP_URL_PATH) ?: '/payment/gateway/doku/webhook.php';

$result = \paygw_doku\helper::handle_webhook($raw, $headers, $requesttarget);
http_response_code($result['httpcode']);
header('Content-Type: application/json');
echo json_encode(['status' => $result['message']]);
