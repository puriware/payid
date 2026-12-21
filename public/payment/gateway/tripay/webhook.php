<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);

require_once(__DIR__ . '/../../../config.php');

$raw = file_get_contents('php://input') ?: '';
$signature = $_SERVER['HTTP_X_CALLBACK_SIGNATURE'] ?? '';
$event = $_SERVER['HTTP_X_CALLBACK_EVENT'] ?? '';

if ($event !== '' && $event !== 'payment_status') {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unsupported callback event']);
    exit;
}

$result = \paygw_tripay\helper::handle_webhook($raw, $signature);
http_response_code($result['httpcode']);
header('Content-Type: application/json');
echo json_encode(['success' => ($result['httpcode'] === 200), 'message' => $result['message']]);
