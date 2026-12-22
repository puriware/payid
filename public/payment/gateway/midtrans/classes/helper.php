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

/**
 * Midtrans Snap API & SHA-512 Webhook Helper.
 *
 * @package    paygw_midtrans
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace paygw_midtrans;

use core\http_client;
use core_payment\helper as payment_helper;

defined('MOODLE_INTERNAL') || die();

/**
 * Handles Midtrans Snap transaction creation and webhook verification.
 */
class helper {

    /**
     * Get Snap API base URL.
     *
     * @param string $environment
     * @return string
     */
    public static function get_snap_base_url(string $environment): string {
        return $environment === 'production'
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';
    }

    /**
     * Get Midtrans Core/Status API base URL.
     *
     * @param string $environment
     * @return string
     */
    public static function get_api_base_url(string $environment): string {
        return $environment === 'production'
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    /**
     * Get Snap.js URL for frontend popup.
     *
     * @param string $environment
     * @return string
     */
    public static function get_snap_js_url(string $environment): string {
        return self::get_snap_base_url($environment) . '/snap/snap.js';
    }

    /**
     * Create a Midtrans Snap transaction and persist record.
     *
     * @param string $component
     * @param string $paymentarea
     * @param int $itemid
     * @param string $description
     * @param \stdClass $user
     * @return array{snaptoken: string, redirecturl: string, snapjsurl: string, clientkey: string, orderid: string}
     */
    public static function create_snap_transaction(
        string $component,
        string $paymentarea,
        int $itemid,
        string $description,
        \stdClass $user
    ): array {
        global $DB;

        $config = payment_helper::get_gateway_configuration($component, $paymentarea, $itemid, 'midtrans');
        $payable = payment_helper::get_payable($component, $paymentarea, $itemid);
        $surcharge = payment_helper::get_gateway_surcharge('midtrans');
        $amount = (int)round(payment_helper::get_rounded_cost($payable->get_amount(), $payable->get_currency(), $surcharge));

        $midtransorderid = 'MT-' . $itemid . '-' . time() . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        $successurl = payment_helper::get_success_url($component, $paymentarea, $itemid)->out(false);
        $expirymins = max(15, (int)($config['expiry_minutes'] ?? 1440));

        $payload = [
            'transaction_details' => [
                'order_id' => $midtransorderid,
                'gross_amount' => $amount,
            ],
            'item_details' => [[
                'id' => $component . '-' . $itemid,
                'price' => $amount,
                'quantity' => 1,
                'name' => \core_text::substr(strip_tags($description), 0, 50),
            ]],
            'customer_details' => [
                'first_name' => $user->firstname,
                'last_name' => $user->lastname,
                'email' => $user->email,
                'phone' => $user->phone1 ?: ($user->phone2 ?: ''),
            ],
            'callbacks' => [
                'finish' => $successurl,
            ],
            'expiry' => [
                'unit' => 'minute',
                'duration' => $expirymins,
            ],
        ];

        if (!empty($config['enabled_payments'])) {
            $channels = array_values(array_filter(array_map('trim', explode(',', (string)$config['enabled_payments']))));
            if (!empty($channels)) {
                $payload['enabled_payments'] = $channels;
            }
        }

        $client = new http_client();
        $url = self::get_snap_base_url($config['environment'] ?? 'sandbox') . '/snap/v1/transactions';
        $response = $client->post($url, [
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'Authorization' => 'Basic ' . base64_encode(($config['serverkey'] ?? '') . ':'),
            ],
            'json' => $payload,
            'http_errors' => false,
        ]);

        $statuscode = $response->getStatusCode();
        $body = json_decode((string)$response->getBody(), true);
        if ($statuscode < 200 || $statuscode >= 300 || empty($body['token'])) {
            $err = $body['error_messages'][0] ?? ('HTTP ' . $statuscode);
            throw new \moodle_exception('apierror', 'paygw_midtrans', '', $err);
        }

        $now = time();
        $DB->insert_record('paygw_midtrans', (object)[
            'paymentid' => 0,
            'accountid' => $payable->get_account_id(),
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
            'userid' => (int)$user->id,
            'midtrans_orderid' => $midtransorderid,
            'snap_token' => $body['token'],
            'redirect_url' => $body['redirect_url'] ?? '',
            'amount' => $amount,
            'currency' => $payable->get_currency(),
            'status' => 'pending',
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        if ($component === 'local_payid' && class_exists('\local_payid\order_manager')) {
            \local_payid\order_manager::update_status($itemid, 'waiting_payment', 'midtrans');
        }

        return [
            'snaptoken' => $body['token'],
            'redirecturl' => $body['redirect_url'] ?? '',
            'snapjsurl' => self::get_snap_js_url($config['environment'] ?? 'sandbox'),
            'clientkey' => $config['clientkey'] ?? '',
            'snapmode' => $config['snap_mode'] ?? 'popup',
            'orderid' => $midtransorderid,
        ];
    }

    /**
     * Verify Midtrans SHA-512 webhook signature.
     *
     * @param array $data
     * @param string $serverkey
     * @return bool
     */
    public static function verify_signature(array $data, string $serverkey): bool {
        $orderid = (string)($data['order_id'] ?? '');
        $statuscode = (string)($data['status_code'] ?? '');
        $grossamount = (string)($data['gross_amount'] ?? '');
        $received = (string)($data['signature_key'] ?? '');

        if ($orderid === '' || $statuscode === '' || $grossamount === '' || $received === '') {
            return false;
        }
        $expected = hash('sha512', $orderid . $statuscode . $grossamount . $serverkey);
        return hash_equals($expected, $received);
    }

    /**
     * Process Midtrans webhook notification safely with Lock API & idempotency.
     *
     * @param array $data
     * @return array{httpcode: int, message: string}
     */
    public static function handle_webhook(array $data): array {
        global $DB;

        $midtransorderid = (string)($data['order_id'] ?? '');
        if ($midtransorderid === '') {
            return ['httpcode' => 400, 'message' => 'Missing order_id'];
        }

        $lockfactory = \core\lock\lock_config::get_lock_factory('paygw_midtrans');
        $lock = $lockfactory->get_lock('mt_' . sha1($midtransorderid), 15);
        if (!$lock) {
            return ['httpcode' => 503, 'message' => 'Busy'];
        }

        try {
            $tx = $DB->get_record('paygw_midtrans', ['midtrans_orderid' => $midtransorderid]);
            if (!$tx) {
                // Handle native Midtrans Subscription API recurring cycle notification.
                $gwsubid = (string)($data['subscription_id'] ?? '');
                if ($gwsubid !== '' && class_exists('\local_payid\recurring_gateway')) {
                    $sub = $DB->get_record('local_payid_subscriptions', [
                        'gateway' => 'midtrans',
                        'gateway_sub_id' => $gwsubid,
                    ]);
                    if ($sub) {
                        $plan = $DB->get_record('local_payid_plans', ['id' => $sub->planid]);
                        $gwrec = $plan ? $DB->get_record('payment_gateways', [
                            'accountid' => (int)$plan->accountid,
                            'gateway' => 'midtrans',
                            'enabled' => 1,
                        ]) : null;
                        $gwcfg = ($gwrec && !empty($gwrec->config)) ? (json_decode($gwrec->config, true) ?: []) : [];
                        $sigkey = !empty($gwcfg['signaturekey']) ? (string)$gwcfg['signaturekey'] : (string)($gwcfg['serverkey'] ?? '');
                        if ($sigkey === '' || !self::verify_signature($data, $sigkey)) {
                            return ['httpcode' => 403, 'message' => 'Invalid signature'];
                        }
                        $txstatus = (string)($data['transaction_status'] ?? '');
                        $fraudstatus = (string)($data['fraud_status'] ?? 'accept');
                        if ($txstatus === 'settlement' || ($txstatus === 'capture' && $fraudstatus === 'accept')) {
                            \local_payid\recurring_gateway::handle_recurring_cycle_paid(
                                'midtrans',
                                $gwsubid,
                                (float)($data['gross_amount'] ?? 0),
                                $midtransorderid
                            );
                        }
                        return ['httpcode' => 200, 'message' => 'OK'];
                    }
                }
                return ['httpcode' => 404, 'message' => 'Transaction not found'];
            }

            $config = payment_helper::get_gateway_configuration($tx->component, $tx->paymentarea, (int)$tx->itemid, 'midtrans');
            $sigkey = !empty($config['signaturekey']) ? (string)$config['signaturekey'] : (string)($config['serverkey'] ?? '');
            if (!self::verify_signature($data, $sigkey)) {
                return ['httpcode' => 403, 'message' => 'Invalid signature'];
            }
            if ((int)round((float)($data['gross_amount'] ?? 0)) < (int)round((float)$tx->amount)) {
                return ['httpcode' => 400, 'message' => 'Amount mismatch'];
            }

            $txstatus = (string)($data['transaction_status'] ?? '');
            $fraudstatus = (string)($data['fraud_status'] ?? 'accept');
            $tx->payment_type = (string)($data['payment_type'] ?? '');
            $tx->raw_notification = json_encode($data);
            $tx->timemodified = time();

            $ispaid = ($txstatus === 'settlement') || ($txstatus === 'capture' && $fraudstatus === 'accept');

            if ($ispaid) {
                if ((int)$tx->paymentid === 0) {
                    $paymentid = payment_helper::save_payment(
                        (int)$tx->accountid,
                        $tx->component,
                        $tx->paymentarea,
                        (int)$tx->itemid,
                        (int)$tx->userid,
                        (float)$tx->amount,
                        $tx->currency,
                        'midtrans'
                    );
                    $tx->paymentid = $paymentid;
                    $tx->status = 'paid';
                    $DB->update_record('paygw_midtrans', $tx);
                    payment_helper::deliver_order($tx->component, $tx->paymentarea, (int)$tx->itemid, $paymentid, (int)$tx->userid);
                }
                return ['httpcode' => 200, 'message' => 'OK'];
            }

            if (in_array($txstatus, ['deny', 'cancel', 'expire', 'failure'], true)) {
                $mapped = ($txstatus === 'expire') ? 'expired' : (($txstatus === 'cancel') ? 'cancelled' : 'failed');
                $tx->status = $mapped;
                $DB->update_record('paygw_midtrans', $tx);
                if ($tx->component === 'local_payid' && class_exists('\local_payid\order_manager')) {
                    \local_payid\order_manager::update_status((int)$tx->itemid, $mapped, 'midtrans');
                }
            } else {
                $tx->status = $txstatus ?: 'pending';
                $DB->update_record('paygw_midtrans', $tx);
            }

            return ['httpcode' => 200, 'message' => 'OK'];
        } finally {
            $lock->release();
        }
    }

    /**
     * Actively query Midtrans Status API (/v2/{order_id}/status) and sync local payment & enrolment.
     * Essential for localhost environments where webhooks cannot reach the server, or delayed webhooks.
     *
     * @param string $midtransorderid
     * @return array{synced: bool, status: string, message: string}
     */
    public static function check_and_sync_transaction(string $midtransorderid): array {
        global $DB;

        $lockfactory = \core\lock\lock_config::get_lock_factory('paygw_midtrans');
        $lock = $lockfactory->get_lock('mt_' . sha1($midtransorderid), 15);
        if (!$lock) {
            return ['synced' => false, 'status' => 'busy', 'message' => 'Lock busy'];
        }

        try {
            $tx = $DB->get_record('paygw_midtrans', ['midtrans_orderid' => $midtransorderid]);
            if (!$tx) {
                return ['synced' => false, 'status' => 'not_found', 'message' => 'Transaction not found'];
            }
            if ((int)$tx->paymentid > 0 && $tx->status === 'paid') {
                return ['synced' => true, 'status' => 'paid', 'message' => 'Already paid'];
            }

            $config = payment_helper::get_gateway_configuration($tx->component, $tx->paymentarea, (int)$tx->itemid, 'midtrans');
            $url = self::get_api_base_url($config['environment'] ?? 'sandbox') . '/v2/' . rawurlencode($midtransorderid) . '/status';

            $client = new http_client();
            $response = $client->get($url, [
                'headers' => [
                    'Accept' => 'application/json',
                    'Authorization' => 'Basic ' . base64_encode(($config['serverkey'] ?? '') . ':'),
                ],
                'http_errors' => false,
            ]);

            $httpcode = $response->getStatusCode();
            $data = json_decode((string)$response->getBody(), true);
            if ($httpcode < 200 || $httpcode >= 300 || !is_array($data)) {
                return ['synced' => false, 'status' => $tx->status, 'message' => 'Midtrans HTTP ' . $httpcode];
            }

            $txstatus = (string)($data['transaction_status'] ?? '');
            $fraudstatus = (string)($data['fraud_status'] ?? 'accept');
            $tx->payment_type = (string)($data['payment_type'] ?? $tx->payment_type);
            $tx->raw_notification = json_encode($data);
            $tx->timemodified = time();

            $ispaid = ($txstatus === 'settlement') || ($txstatus === 'capture' && $fraudstatus === 'accept');
            if ($ispaid && (int)round((float)($data['gross_amount'] ?? 0)) >= (int)round((float)$tx->amount)) {
                if ((int)$tx->paymentid === 0) {
                    $paymentid = payment_helper::save_payment(
                        (int)$tx->accountid,
                        $tx->component,
                        $tx->paymentarea,
                        (int)$tx->itemid,
                        (int)$tx->userid,
                        (float)$tx->amount,
                        $tx->currency,
                        'midtrans'
                    );
                    $tx->paymentid = $paymentid;
                    $tx->status = 'paid';
                    $DB->update_record('paygw_midtrans', $tx);
                    payment_helper::deliver_order($tx->component, $tx->paymentarea, (int)$tx->itemid, $paymentid, (int)$tx->userid);
                }
                return ['synced' => true, 'status' => 'paid', 'message' => 'Payment confirmed via Midtrans Status API'];
            }

            if (in_array($txstatus, ['deny', 'cancel', 'expire', 'failure'], true)) {
                $mapped = ($txstatus === 'expire') ? 'expired' : (($txstatus === 'cancel') ? 'cancelled' : 'failed');
                $tx->status = $mapped;
                $DB->update_record('paygw_midtrans', $tx);
                if ($tx->component === 'local_payid' && class_exists('\local_payid\order_manager')) {
                    \local_payid\order_manager::update_status((int)$tx->itemid, $mapped, 'midtrans');
                }
                return ['synced' => true, 'status' => $mapped, 'message' => 'Status updated: ' . $mapped];
            }

            $DB->update_record('paygw_midtrans', $tx);
            return ['synced' => false, 'status' => $txstatus ?: $tx->status, 'message' => 'Still ' . ($txstatus ?: 'pending')];
        } finally {
            $lock->release();
        }
    }

    /**
     * Sync latest Midtrans transaction(s) for a Moodle component item (e.g. local_payid order).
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

        $txs = $DB->get_records('paygw_midtrans', [
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
        ], 'id DESC', '*', 0, 3);

        $last = ['synced' => false, 'status' => 'pending', 'message' => 'No Midtrans transaction found'];
        foreach ($txs as $tx) {
            $res = self::check_and_sync_transaction($tx->midtrans_orderid);
            $last = $res;
            if ($res['status'] === 'paid') {
                return $res;
            }
        }
        return $last;
    }
}
