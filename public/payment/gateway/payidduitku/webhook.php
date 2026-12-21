<?php
define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);

require_once(__DIR__ . '/../../../config.php');

$data = $_POST;
if (empty($data)) {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw ?: '', true);
    if (is_array($decoded)) {
        $data = $decoded;
    }
}

if (!is_array($data) || empty($data)) {
    http_response_code(400);
    echo 'Bad Request';
    exit;
}

$result = \paygw_payidduitku\helper::handle_webhook($data);
http_response_code($result['httpcode']);
echo $result['message'];
