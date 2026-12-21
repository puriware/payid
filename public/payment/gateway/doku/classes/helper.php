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

namespace paygw_doku;

use core\http_client;
use core_payment\helper as payment_helper;

defined('MOODLE_INTERNAL') || die();

/**
 * Handles DOKU Jokul Checkout API calls and HMAC-SHA256 Digest/Signature verification.
 */
class helper {

    private const TARGET_PATH = '/checkout/v1/payment';

    public static function get_base_url(string $environment): string {
        return $environment === 'production'
            ? 'https://api.doku.com'
            : 'https://api-sandbox.doku.com';
    }

    /**
     * Build DOKU Jokul HMAC-SHA256 signature.
     *
     * @param string $clientid
     * @param string $requestid
     * @param string $timestamp
     * @param string $targetpath
     * @param string $rawbody
     * @param string $secretkey
     * @return string
     */
    public static function build_signature(
        string $clientid,
        string $requestid,
        string $timestamp,
        string $targetpath,
        string $rawbody,
        string $secretkey
    ): string {
        $digest = base64_encode(hash('sha256', $rawbody, true));
        $component = "Client-Id:{$clientid}\n"
            . "Request-Id:{$requestid}\n"
            . "Request-Timestamp:{$timestamp}\n"
            . "Request-Target:{$targetpath}\n"
            . "Digest:{$digest}";
        return 'HMACSHA256=' . base64_encode(hash_hmac('sha256', $component, $secretkey, true));
    }

    /**
     * Build DOKU Jokul HMAC-SHA256 signature for GET requests (no Digest header).
     *
     * @param string $clientid
     * @param string $requestid
     * @param string $timestamp
     * @param string $targetpath
     * @param string $secretkey
     * @return string
     */
    public static function build_get_signature(
        string $clientid,
        string $requestid,
        string $timestamp,
        string $targetpath,
        string $secretkey
    ): string {
        $component = "Client-Id:{$clientid}\n"
            . "Request-Id:{$requestid}\n"
            . "Request-Timestamp:{$timestamp}\n"
            . "Request-Target:{$targetpath}";
        return 'HMACSHA256=' . base64_encode(hash_hmac('sha256', $component, $secretkey, true));
    }

    public static function create_checkout(
        string $component,
        string $paymentarea,
        int $itemid,
        string $description,
        \stdClass $user
    ): array {
        global $DB;

        $config = payment_helper::get_gateway_configuration($component, $paymentarea, $itemid, 'doku');
        $payable = payment_helper::get_payable($component, $paymentarea, $itemid);
        $surcharge = payment_helper::get_gateway_surcharge('doku');
        $amount = (int)round(payment_helper::get_rounded_cost($payable->get_amount(), $payable->get_currency(), $surcharge));

        $clientid = (string)($config['clientid'] ?? '');
        $secretkey = (string)($config['secretkey'] ?? '');
        $invoicenumber = 'DKU-' . $itemid . '-' . time() . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        $requestid = bin2hex(random_bytes(16));
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        $expirymins = max(15, (int)($config['expiry_minutes'] ?? 1440));
        $callbackurl = payment_helper::get_success_url($component, $paymentarea, $itemid)->out(false);
        $cancelurl = (new \moodle_url('/local/payid/orders.php'))->out(false);
        $cleanphone = preg_replace('/[^0-9]/', '', (string)($user->phone1 ?: '')) ?: '628000000000';

        $payload = [
            'order' => [
                'amount' => $amount,
                'invoice_number' => $invoicenumber,
                'currency' => $payable->get_currency(),
                'callback_url' => $callbackurl,
                'callback_url_cancel' => $cancelurl,
                'line_items' => [[
                    'name' => \core_text::substr(strip_tags($description), 0, 100),
                    'price' => $amount,
                    'quantity' => 1,
                ]],
            ],
            'payment' => [
                'payment_due_date' => $expirymins,
            ],
            'customer' => [
                'id' => (string)$user->id,
                'name' => fullname($user),
                'email' => $user->email,
                'phone' => $cleanphone,
            ],
        ];

        if (!empty($config['payment_method_types'])) {
            $types = array_values(array_filter(array_map('trim', explode(',', strtoupper((string)$config['payment_method_types'])))));
            if (!empty($types)) {
                $payload['payment']['payment_method_types'] = $types;
            }
        }

        $rawbody = json_encode($payload);
        $signature = self::build_signature($clientid, $requestid, $timestamp, self::TARGET_PATH, $rawbody, $secretkey);

        $client = new http_client();
        $response = $client->post(self::get_base_url($config['environment'] ?? 'sandbox') . self::TARGET_PATH, [
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'Client-Id' => $clientid,
                'Request-Id' => $requestid,
                'Request-Timestamp' => $timestamp,
                'Signature' => $signature,
            ],
            'body' => $rawbody,
            'http_errors' => false,
        ]);

        $statuscode = $response->getStatusCode();
        $body = json_decode((string)$response->getBody(), true);
        $paymenturl = $body['response']['payment']['url'] ?? '';
        if ($statuscode < 200 || $statuscode >= 300 || $paymenturl === '') {
            $err = $body['error']['message'] ?? ($body['message'][0] ?? ('HTTP ' . $statuscode));
            throw new \moodle_exception('apierror', 'paygw_doku', '', $err);
        }

        $now = time();
        $DB->insert_record('paygw_doku', (object)[
            'paymentid' => 0,
            'accountid' => $payable->get_account_id(),
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
            'userid' => (int)$user->id,
            'invoice_number' => $invoicenumber,
            'payment_url' => $paymenturl,
            'amount' => $amount,
            'currency' => $payable->get_currency(),
            'status' => 'pending',
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        if ($component === 'local_payid' && class_exists('\local_payid\order_manager')) {
            \local_payid\order_manager::update_status($itemid, 'waiting_payment', 'doku');
        }

        return [
            'redirecturl' => $paymenturl,
            'invoicenumber' => $invoicenumber,
        ];
    }

    public static function handle_webhook(string $rawjson, array $headers, string $requesttarget): array {
        global $DB;

        $data = json_decode($rawjson, true);
        $invoicenumber = (string)($data['order']['invoice_number'] ?? '');
        if (!is_array($data) || $invoicenumber === '') {
            return ['httpcode' => 400, 'message' => 'Missing invoice_number'];
        }

        $lockfactory = \core\lock\lock_config::get_lock_factory('paygw_doku');
        $lock = $lockfactory->get_lock('dku_' . sha1($invoicenumber), 15);
        if (!$lock) {
            return ['httpcode' => 503, 'message' => 'Busy'];
        }

        try {
            $tx = $DB->get_record('paygw_doku', ['invoice_number' => $invoicenumber]);
            if (!$tx) {
                return ['httpcode' => 404, 'message' => 'Transaction not found'];
            }

            $config = payment_helper::get_gateway_configuration($tx->component, $tx->paymentarea, (int)$tx->itemid, 'doku');
            $clientid = (string)($headers['client-id'] ?? '');
            $requestid = (string)($headers['request-id'] ?? '');
            $timestamp = (string)($headers['request-timestamp'] ?? '');
            $receivedsig = (string)($headers['signature'] ?? '');

            $expectedclientid = (string)($config['clientid'] ?? '');
            if ($expectedclientid === '' || !hash_equals($expectedclientid, $clientid)) {
                return ['httpcode' => 403, 'message' => 'Invalid Client-Id'];
            }
            if ((int)round((float)($data['order']['amount'] ?? 0)) < (int)round((float)$tx->amount)) {
                return ['httpcode' => 400, 'message' => 'Amount mismatch'];
            }

            $expected = self::build_signature(
                $clientid,
                $requestid,
                $timestamp,
                $requesttarget,
                $rawjson,
                (string)($config['secretkey'] ?? '')
            );

            if ($receivedsig === '' || !hash_equals($expected, $receivedsig)) {
                return ['httpcode' => 403, 'message' => 'Invalid signature'];
            }

            $status = strtoupper((string)($data['transaction']['status'] ?? ''));
            $tx->channel_id = (string)($data['channel']['id'] ?? '');
            $tx->raw_notification = $rawjson;
            $tx->timemodified = time();

            if ($status === 'SUCCESS') {
                if ((int)$tx->paymentid === 0) {
                    $paymentid = payment_helper::save_payment(
                        (int)$tx->accountid,
                        $tx->component,
                        $tx->paymentarea,
                        (int)$tx->itemid,
                        (int)$tx->userid,
                        (float)$tx->amount,
                        $tx->currency,
                        'doku'
                    );
                    $tx->paymentid = $paymentid;
                    $tx->status = 'paid';
                    $DB->update_record('paygw_doku', $tx);
                    payment_helper::deliver_order($tx->component, $tx->paymentarea, (int)$tx->itemid, $paymentid, (int)$tx->userid);
                }
                return ['httpcode' => 200, 'message' => 'OK'];
            }

            if (in_array($status, ['FAILED', 'EXPIRED'], true)) {
                $mapped = strtolower($status);
                $tx->status = $mapped;
                $DB->update_record('paygw_doku', $tx);
                if ($tx->component === 'local_payid' && class_exists('\local_payid\order_manager')) {
                    \local_payid\order_manager::update_status((int)$tx->itemid, $mapped, 'doku');
                }
            }

            return ['httpcode' => 200, 'message' => 'OK'];
        } finally {
            $lock->release();
        }
    }

    /**
     * Actively query DOKU Jokul Order Status API (GET /orders/v1/status/{invoice_number}).
     *
     * @param string $invoicenumber
     * @return array{synced: bool, status: string, message: string}
     */
    public static function check_and_sync_transaction(string $invoicenumber): array {
        global $DB;

        $lockfactory = \core\lock\lock_config::get_lock_factory('paygw_doku');
        $lock = $lockfactory->get_lock('dku_' . sha1($invoicenumber), 15);
        if (!$lock) {
            return ['synced' => false, 'status' => 'busy', 'message' => 'Lock busy'];
        }

        try {
            $tx = $DB->get_record('paygw_doku', ['invoice_number' => $invoicenumber]);
            if (!$tx) {
                return ['synced' => false, 'status' => 'not_found', 'message' => 'Transaction not found'];
            }
            if ((int)$tx->paymentid > 0 && $tx->status === 'paid') {
                return ['synced' => true, 'status' => 'paid', 'message' => 'Already paid'];
            }

            $config = payment_helper::get_gateway_configuration($tx->component, $tx->paymentarea, (int)$tx->itemid, 'doku');
            $clientid = (string)($config['clientid'] ?? '');
            $secretkey = (string)($config['secretkey'] ?? '');
            $targetpath = '/orders/v1/status/' . rawurlencode($invoicenumber);
            $requestid = bin2hex(random_bytes(16));
            $timestamp = gmdate('Y-m-d\TH:i:s\Z');
            $signature = self::build_get_signature($clientid, $requestid, $timestamp, $targetpath, $secretkey);

            $client = new http_client();
            $response = $client->get(self::get_base_url($config['environment'] ?? 'sandbox') . $targetpath, [
                'headers' => [
                    'Accept' => 'application/json',
                    'Client-Id' => $clientid,
                    'Request-Id' => $requestid,
                    'Request-Timestamp' => $timestamp,
                    'Signature' => $signature,
                ],
                'http_errors' => false,
            ]);

            $httpcode = $response->getStatusCode();
            $data = json_decode((string)$response->getBody(), true);
            if ($httpcode < 200 || $httpcode >= 300 || !is_array($data)) {
                return ['synced' => false, 'status' => $tx->status, 'message' => 'DOKU HTTP ' . $httpcode];
            }

            $status = strtoupper((string)($data['transaction']['status'] ?? ''));
            $tx->channel_id = (string)($data['channel']['id'] ?? $tx->channel_id);
            $tx->raw_notification = json_encode($data);
            $tx->timemodified = time();

            $amount = (int)round((float)($data['order']['amount'] ?? $tx->amount));
            if ($status === 'SUCCESS' && $amount >= (int)round((float)$tx->amount)) {
                if ((int)$tx->paymentid === 0) {
                    $paymentid = payment_helper::save_payment(
                        (int)$tx->accountid,
                        $tx->component,
                        $tx->paymentarea,
                        (int)$tx->itemid,
                        (int)$tx->userid,
                        (float)$tx->amount,
                        $tx->currency,
                        'doku'
                    );
                    $tx->paymentid = $paymentid;
                    $tx->status = 'paid';
                    $DB->update_record('paygw_doku', $tx);
                    payment_helper::deliver_order($tx->component, $tx->paymentarea, (int)$tx->itemid, $paymentid, (int)$tx->userid);
                }
                return ['synced' => true, 'status' => 'paid', 'message' => 'Payment confirmed via DOKU Status API'];
            }

            if (in_array($status, ['FAILED', 'EXPIRED'], true)) {
                $mapped = strtolower($status);
                $tx->status = $mapped;
                $DB->update_record('paygw_doku', $tx);
                if ($tx->component === 'local_payid' && class_exists('\local_payid\order_manager')) {
                    \local_payid\order_manager::update_status((int)$tx->itemid, $mapped, 'doku');
                }
                return ['synced' => true, 'status' => $mapped, 'message' => 'Status updated: ' . $mapped];
            }

            $DB->update_record('paygw_doku', $tx);
            return ['synced' => false, 'status' => strtolower($status ?: $tx->status), 'message' => 'Still ' . ($status ?: 'PENDING')];
        } finally {
            $lock->release();
        }
    }

    /**
     * Sync latest DOKU transaction(s) for a Moodle component item.
     *
     * @param int $itemid
     * @param string $component
     * @param string $paymentarea
     * @return array{synced: bool, status: string, message: string}
     */
    public static function sync_order_status(
        int $itemid,
        string $component = 'local_payid',
        string $paymentarea = 'order'
    ): array {
        global $DB;
        $txs = $DB->get_records('paygw_doku', [
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
        ], 'id DESC', '*', 0, 3);

        $last = ['synced' => false, 'status' => 'pending', 'message' => 'No DOKU transaction found'];
        foreach ($txs as $tx) {
            $res = self::check_and_sync_transaction($tx->invoice_number);
            $last = $res;
            if ($res['status'] === 'paid') {
                return $res;
            }
        }
        return $last;
    }
}
