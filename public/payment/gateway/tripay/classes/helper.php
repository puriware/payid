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

namespace paygw_tripay;

use core\http_client;
use core_payment\helper as payment_helper;

defined('MOODLE_INTERNAL') || die();

/**
 * Handles Tripay Closed Payment API calls and HMAC-SHA256 webhook verification.
 */
class helper {

    public static function get_api_url(string $environment): string {
        return $environment === 'production'
            ? 'https://tripay.co.id/api/transaction/create'
            : 'https://tripay.co.id/api-sandbox/transaction/create';
    }

    public static function get_detail_api_url(string $environment): string {
        return $environment === 'production'
            ? 'https://tripay.co.id/api/transaction/detail'
            : 'https://tripay.co.id/api-sandbox/transaction/detail';
    }

    public static function create_transaction(
        string $component,
        string $paymentarea,
        int $itemid,
        string $description,
        \stdClass $user
    ): array {
        global $DB;

        $config = payment_helper::get_gateway_configuration($component, $paymentarea, $itemid, 'tripay');
        $payable = payment_helper::get_payable($component, $paymentarea, $itemid);
        $surcharge = payment_helper::get_gateway_surcharge('tripay');
        $amount = (int)round(payment_helper::get_rounded_cost($payable->get_amount(), $payable->get_currency(), $surcharge));

        $merchantcode = (string)($config['merchantcode'] ?? '');
        $apikey = (string)($config['apikey'] ?? '');
        $privatekey = (string)($config['privatekey'] ?? '');
        $channel = (string)($config['channel'] ?? 'QRIS');
        $merchantref = 'TPY-' . $itemid . '-' . time() . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        $returnurl = payment_helper::get_success_url($component, $paymentarea, $itemid)->out(false);
        $expiryhours = max(1, (int)($config['expiry_hours'] ?? 24));
        $signature = hash_hmac('sha256', $merchantcode . $merchantref . $amount, $privatekey);

        $payload = [
            'method' => $channel,
            'merchant_ref' => $merchantref,
            'amount' => $amount,
            'customer_name' => fullname($user),
            'customer_email' => $user->email,
            'customer_phone' => preg_replace('/[^0-9]/', '', (string)($user->phone1 ?: '')) ?: '08000000000',
            'order_items' => [[
                'sku' => $component . '-' . $itemid,
                'name' => \core_text::substr(strip_tags($description), 0, 100),
                'price' => $amount,
                'quantity' => 1,
            ]],
            'return_url' => $returnurl,
            'expired_time' => time() + ($expiryhours * HOURSECS),
            'signature' => $signature,
        ];

        $client = new http_client();
        $response = $client->post(self::get_api_url($config['environment'] ?? 'sandbox'), [
            'headers' => [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer ' . $apikey,
            ],
            'json' => $payload,
            'http_errors' => false,
        ]);

        $statuscode = $response->getStatusCode();
        $body = json_decode((string)$response->getBody(), true);
        if ($statuscode < 200 || $statuscode >= 300 || empty($body['success']) || empty($body['data']['checkout_url'])) {
            $err = $body['message'] ?? ('HTTP ' . $statuscode);
            throw new \moodle_exception('apierror', 'paygw_tripay', '', $err);
        }

        $now = time();
        $DB->insert_record('paygw_tripay', (object)[
            'paymentid' => 0,
            'accountid' => $payable->get_account_id(),
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
            'userid' => (int)$user->id,
            'merchant_ref' => $merchantref,
            'reference' => $body['data']['reference'] ?? '',
            'checkout_url' => $body['data']['checkout_url'],
            'amount' => $amount,
            'currency' => $payable->get_currency(),
            'status' => 'pending',
            'payment_method' => $channel,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        if ($component === 'local_payid' && class_exists('\local_payid\order_manager')) {
            \local_payid\order_manager::update_status($itemid, 'waiting_payment', 'tripay');
        }

        return [
            'redirecturl' => $body['data']['checkout_url'],
            'merchantref' => $merchantref,
        ];
    }

    public static function handle_webhook(string $rawjson, string $receivedsignature): array {
        global $DB;

        $data = json_decode($rawjson, true);
        if (!is_array($data) || empty($data['merchant_ref'])) {
            return ['httpcode' => 400, 'message' => 'Invalid payload'];
        }

        $merchantref = (string)$data['merchant_ref'];
        $lockfactory = \core\lock\lock_config::get_lock_factory('paygw_tripay');
        $lock = $lockfactory->get_lock('tpy_' . sha1($merchantref), 15);
        if (!$lock) {
            return ['httpcode' => 503, 'message' => 'Busy'];
        }

        try {
            $tx = $DB->get_record('paygw_tripay', ['merchant_ref' => $merchantref]);
            if (!$tx) {
                return ['httpcode' => 404, 'message' => 'Transaction not found'];
            }

            $config = payment_helper::get_gateway_configuration($tx->component, $tx->paymentarea, (int)$tx->itemid, 'tripay');
            $privatekey = (string)($config['privatekey'] ?? '');
            $expected = hash_hmac('sha256', $rawjson, $privatekey);
            if ($privatekey === '' || !hash_equals($expected, $receivedsignature)) {
                return ['httpcode' => 403, 'message' => 'Invalid signature'];
            }
            $cbamount = (float)($data['total_amount'] ?? ($data['amount_received'] ?? 0));
            if ($cbamount > 0 && $cbamount < (float)$tx->amount) {
                return ['httpcode' => 400, 'message' => 'Amount mismatch'];
            }

            $status = strtoupper((string)($data['status'] ?? ''));
            $tx->raw_notification = $rawjson;
            $tx->timemodified = time();

            if ($status === 'PAID') {
                if ((int)$tx->paymentid === 0) {
                    $paymentid = payment_helper::save_payment(
                        (int)$tx->accountid,
                        $tx->component,
                        $tx->paymentarea,
                        (int)$tx->itemid,
                        (int)$tx->userid,
                        (float)$tx->amount,
                        $tx->currency,
                        'tripay'
                    );
                    $tx->paymentid = $paymentid;
                    $tx->status = 'paid';
                    $DB->update_record('paygw_tripay', $tx);
                    payment_helper::deliver_order($tx->component, $tx->paymentarea, (int)$tx->itemid, $paymentid, (int)$tx->userid);
                }
                return ['httpcode' => 200, 'message' => 'OK'];
            }

            if (in_array($status, ['EXPIRED', 'FAILED'], true)) {
                $mapped = strtolower($status);
                $tx->status = $mapped;
                $DB->update_record('paygw_tripay', $tx);
                if ($tx->component === 'local_payid' && class_exists('\local_payid\order_manager')) {
                    \local_payid\order_manager::update_status((int)$tx->itemid, $mapped, 'tripay');
                }
            }

            return ['httpcode' => 200, 'message' => 'OK'];
        } finally {
            $lock->release();
        }
    }

    /**
     * Actively query Tripay Transaction Detail API and sync payment & enrolment.
     *
     * @param string $merchantref
     * @return array{synced: bool, status: string, message: string}
     */
    public static function check_and_sync_transaction(string $merchantref): array {
        global $DB;

        $lockfactory = \core\lock\lock_config::get_lock_factory('paygw_tripay');
        $lock = $lockfactory->get_lock('tpy_' . sha1($merchantref), 15);
        if (!$lock) {
            return ['synced' => false, 'status' => 'busy', 'message' => 'Lock busy'];
        }

        try {
            $tx = $DB->get_record('paygw_tripay', ['merchant_ref' => $merchantref]);
            if (!$tx || empty($tx->reference)) {
                return ['synced' => false, 'status' => 'not_found', 'message' => 'Transaction not found'];
            }
            if ((int)$tx->paymentid > 0 && $tx->status === 'paid') {
                return ['synced' => true, 'status' => 'paid', 'message' => 'Already paid'];
            }

            $config = payment_helper::get_gateway_configuration($tx->component, $tx->paymentarea, (int)$tx->itemid, 'tripay');
            $url = self::get_detail_api_url($config['environment'] ?? 'sandbox') . '?reference=' . rawurlencode($tx->reference);

            $client = new http_client();
            $response = $client->get($url, [
                'headers' => [
                    'Accept' => 'application/json',
                    'Authorization' => 'Bearer ' . (string)($config['apikey'] ?? ''),
                ],
                'http_errors' => false,
            ]);

            $httpcode = $response->getStatusCode();
            $body = json_decode((string)$response->getBody(), true);
            $data = $body['data'] ?? null;
            if ($httpcode < 200 || $httpcode >= 300 || !is_array($data)) {
                return ['synced' => false, 'status' => $tx->status, 'message' => 'Tripay HTTP ' . $httpcode];
            }

            $status = strtoupper((string)($data['status'] ?? ''));
            $tx->raw_notification = json_encode($data);
            $tx->timemodified = time();

            $amount = (float)($data['amount'] ?? ($data['amount_received'] ?? 0));
            if ($status === 'PAID' && $amount >= (float)$tx->amount) {
                if ((int)$tx->paymentid === 0) {
                    $paymentid = payment_helper::save_payment(
                        (int)$tx->accountid,
                        $tx->component,
                        $tx->paymentarea,
                        (int)$tx->itemid,
                        (int)$tx->userid,
                        (float)$tx->amount,
                        $tx->currency,
                        'tripay'
                    );
                    $tx->paymentid = $paymentid;
                    $tx->status = 'paid';
                    $DB->update_record('paygw_tripay', $tx);
                    payment_helper::deliver_order($tx->component, $tx->paymentarea, (int)$tx->itemid, $paymentid, (int)$tx->userid);
                }
                return ['synced' => true, 'status' => 'paid', 'message' => 'Payment confirmed via Tripay API'];
            }

            if (in_array($status, ['EXPIRED', 'FAILED'], true)) {
                $mapped = strtolower($status);
                $tx->status = $mapped;
                $DB->update_record('paygw_tripay', $tx);
                if ($tx->component === 'local_payid' && class_exists('\local_payid\order_manager')) {
                    \local_payid\order_manager::update_status((int)$tx->itemid, $mapped, 'tripay');
                }
                return ['synced' => true, 'status' => $mapped, 'message' => 'Status updated: ' . $mapped];
            }

            $DB->update_record('paygw_tripay', $tx);
            return ['synced' => false, 'status' => strtolower($status ?: $tx->status), 'message' => 'Still ' . ($status ?: 'UNPAID')];
        } finally {
            $lock->release();
        }
    }

    /**
     * Sync latest Tripay transaction(s) for a Moodle component item.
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
        $txs = $DB->get_records('paygw_tripay', [
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
        ], 'id DESC', '*', 0, 3);

        $last = ['synced' => false, 'status' => 'pending', 'message' => 'No Tripay transaction found'];
        foreach ($txs as $tx) {
            $res = self::check_and_sync_transaction($tx->merchant_ref);
            $last = $res;
            if ($res['status'] === 'paid') {
                return $res;
            }
        }
        return $last;
    }
}
