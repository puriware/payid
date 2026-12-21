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

namespace paygw_payidduitku;

use core\http_client;
use core_payment\helper as payment_helper;

defined('MOODLE_INTERNAL') || die();

/**
 * Handles Duitku POP API calls and callback signature verification.
 */
class helper {

    public static function get_api_url(string $environment): string {
        return $environment === 'production'
            ? 'https://api-prod.duitku.com/api/merchant/createInvoice'
            : 'https://api-sandbox.duitku.com/api/merchant/createInvoice';
    }

    public static function get_status_api_url(string $environment): string {
        return $environment === 'production'
            ? 'https://passport.duitku.com/webapi/api/merchant/transactionStatus'
            : 'https://sandbox.duitku.com/webapi/api/merchant/transactionStatus';
    }

    public static function create_invoice(
        string $component,
        string $paymentarea,
        int $itemid,
        string $description,
        \stdClass $user
    ): array {
        global $DB;

        $config = payment_helper::get_gateway_configuration($component, $paymentarea, $itemid, 'payidduitku');
        $payable = payment_helper::get_payable($component, $paymentarea, $itemid);
        $surcharge = payment_helper::get_gateway_surcharge('payidduitku');
        $amount = (int)round(payment_helper::get_rounded_cost($payable->get_amount(), $payable->get_currency(), $surcharge));

        $merchantcode = (string)($config['merchantcode'] ?? '');
        $apikey = (string)($config['apikey'] ?? '');
        $merchantorderid = 'DTK-' . $itemid . '-' . time() . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        $callbackurl = (new \moodle_url('/payment/gateway/payidduitku/webhook.php'))->out(false);
        $returnurl = payment_helper::get_success_url($component, $paymentarea, $itemid)->out(false);
        $timestamp = (string)round(microtime(true) * 1000);
        $signature = hash('sha256', $merchantcode . $timestamp . $apikey);
        $expirymins = max(15, (int)($config['expiry_minutes'] ?? 1440));

        $payload = [
            'paymentAmount' => $amount,
            'merchantOrderId' => $merchantorderid,
            'productDetails' => \core_text::substr(strip_tags($description), 0, 255),
            'customerVaName' => fullname($user),
            'email' => $user->email,
            'phoneNumber' => preg_replace('/[^0-9]/', '', (string)($user->phone1 ?: '')) ?: '08000000000',
            'callbackUrl' => $callbackurl,
            'returnUrl' => $returnurl,
            'expiryPeriod' => $expirymins,
        ];

        if (!empty($config['paymentmethod'])) {
            $payload['paymentMethod'] = strtoupper(trim((string)$config['paymentmethod']));
        }

        $client = new http_client();
        $response = $client->post(self::get_api_url($config['environment'] ?? 'sandbox'), [
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'x-duitku-signature' => $signature,
                'x-duitku-timestamp' => $timestamp,
                'x-duitku-merchantcode' => $merchantcode,
            ],
            'json' => $payload,
            'http_errors' => false,
        ]);

        $statuscode = $response->getStatusCode();
        $body = json_decode((string)$response->getBody(), true);
        if ($statuscode < 200 || $statuscode >= 300 || empty($body['paymentUrl'])) {
            $err = $body['Message'] ?? ($body['statusMessage'] ?? ('HTTP ' . $statuscode));
            throw new \moodle_exception('apierror', 'paygw_payidduitku', '', $err);
        }

        $now = time();
        $DB->insert_record('paygw_payidduitku', (object)[
            'paymentid' => 0,
            'accountid' => $payable->get_account_id(),
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
            'userid' => (int)$user->id,
            'merchant_order_id' => $merchantorderid,
            'reference' => $body['reference'] ?? '',
            'payment_url' => $body['paymentUrl'],
            'amount' => $amount,
            'currency' => $payable->get_currency(),
            'status' => 'pending',
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        if ($component === 'local_payid' && class_exists('\local_payid\order_manager')) {
            \local_payid\order_manager::update_status($itemid, 'waiting_payment', 'payidduitku');
        }

        return [
            'redirecturl' => $body['paymentUrl'],
            'orderid' => $merchantorderid,
        ];
    }

    public static function verify_callback_signature(array $data, string $merchantcode, string $apikey): bool {
        $received = (string)($data['signature'] ?? '');
        $amount = (string)($data['amount'] ?? '');
        $orderid = (string)($data['merchantOrderId'] ?? '');
        if ($received === '' || $amount === '' || $orderid === '') {
            return false;
        }
        $expected = md5($merchantcode . $amount . $orderid . $apikey);
        return hash_equals($expected, $received);
    }

    public static function handle_webhook(array $data): array {
        global $DB;

        $merchantorderid = (string)($data['merchantOrderId'] ?? '');
        if ($merchantorderid === '') {
            return ['httpcode' => 400, 'message' => 'Missing merchantOrderId'];
        }

        $lockfactory = \core\lock\lock_config::get_lock_factory('paygw_payidduitku');
        $lock = $lockfactory->get_lock('dtk_' . sha1($merchantorderid), 15);
        if (!$lock) {
            return ['httpcode' => 503, 'message' => 'Busy'];
        }

        try {
            $tx = $DB->get_record('paygw_payidduitku', ['merchant_order_id' => $merchantorderid]);
            if (!$tx) {
                return ['httpcode' => 404, 'message' => 'Transaction not found'];
            }

            $config = payment_helper::get_gateway_configuration($tx->component, $tx->paymentarea, (int)$tx->itemid, 'payidduitku');
            if (!self::verify_callback_signature($data, (string)($config['merchantcode'] ?? ''), (string)($config['apikey'] ?? ''))) {
                return ['httpcode' => 403, 'message' => 'Invalid signature'];
            }
            if ((int)round((float)($data['amount'] ?? 0)) < (int)round((float)$tx->amount)) {
                return ['httpcode' => 400, 'message' => 'Amount mismatch'];
            }

            $resultcode = (string)($data['resultCode'] ?? '');
            $tx->payment_code = (string)($data['paymentCode'] ?? '');
            $tx->raw_notification = json_encode($data);
            $tx->timemodified = time();

            if ($resultcode === '00') {
                if ((int)$tx->paymentid === 0) {
                    $paymentid = payment_helper::save_payment(
                        (int)$tx->accountid,
                        $tx->component,
                        $tx->paymentarea,
                        (int)$tx->itemid,
                        (int)$tx->userid,
                        (float)$tx->amount,
                        $tx->currency,
                        'payidduitku'
                    );
                    $tx->paymentid = $paymentid;
                    $tx->status = 'paid';
                    $DB->update_record('paygw_payidduitku', $tx);
                    payment_helper::deliver_order($tx->component, $tx->paymentarea, (int)$tx->itemid, $paymentid, (int)$tx->userid);
                }
                return ['httpcode' => 200, 'message' => 'OK'];
            }

            $tx->status = 'failed';
            $DB->update_record('paygw_payidduitku', $tx);
            if ($tx->component === 'local_payid' && class_exists('\local_payid\order_manager')) {
                \local_payid\order_manager::update_status((int)$tx->itemid, 'failed', 'payidduitku');
            }

            return ['httpcode' => 200, 'message' => 'OK'];
        } finally {
            $lock->release();
        }
    }

    /**
     * Actively query Duitku Transaction Status API and sync payment & enrolment.
     *
     * @param string $merchantorderid
     * @return array{synced: bool, status: string, message: string}
     */
    public static function check_and_sync_transaction(string $merchantorderid): array {
        global $DB;

        $lockfactory = \core\lock\lock_config::get_lock_factory('paygw_payidduitku');
        $lock = $lockfactory->get_lock('dtk_' . sha1($merchantorderid), 15);
        if (!$lock) {
            return ['synced' => false, 'status' => 'busy', 'message' => 'Lock busy'];
        }

        try {
            $tx = $DB->get_record('paygw_payidduitku', ['merchant_order_id' => $merchantorderid]);
            if (!$tx) {
                return ['synced' => false, 'status' => 'not_found', 'message' => 'Transaction not found'];
            }
            if ((int)$tx->paymentid > 0 && $tx->status === 'paid') {
                return ['synced' => true, 'status' => 'paid', 'message' => 'Already paid'];
            }

            $config = payment_helper::get_gateway_configuration($tx->component, $tx->paymentarea, (int)$tx->itemid, 'payidduitku');
            $merchantcode = (string)($config['merchantcode'] ?? '');
            $apikey = (string)($config['apikey'] ?? '');
            $sig = md5($merchantcode . $merchantorderid . $apikey);

            $client = new http_client();
            $response = $client->post(self::get_status_api_url($config['environment'] ?? 'sandbox'), [
                'headers' => ['Accept' => 'application/json', 'Content-Type' => 'application/json'],
                'json' => [
                    'merchantCode' => $merchantcode,
                    'merchantOrderId' => $merchantorderid,
                    'signature' => $sig,
                ],
                'http_errors' => false,
            ]);

            $httpcode = $response->getStatusCode();
            $data = json_decode((string)$response->getBody(), true);
            if ($httpcode < 200 || $httpcode >= 300 || !is_array($data)) {
                return ['synced' => false, 'status' => $tx->status, 'message' => 'Duitku HTTP ' . $httpcode];
            }

            $statuscode = (string)($data['statusCode'] ?? '');
            $tx->raw_notification = json_encode($data);
            $tx->timemodified = time();

            if ($statuscode === '00' && (int)round((float)($data['amount'] ?? 0)) >= (int)round((float)$tx->amount)) {
                if ((int)$tx->paymentid === 0) {
                    $paymentid = payment_helper::save_payment(
                        (int)$tx->accountid,
                        $tx->component,
                        $tx->paymentarea,
                        (int)$tx->itemid,
                        (int)$tx->userid,
                        (float)$tx->amount,
                        $tx->currency,
                        'payidduitku'
                    );
                    $tx->paymentid = $paymentid;
                    $tx->status = 'paid';
                    $DB->update_record('paygw_payidduitku', $tx);
                    payment_helper::deliver_order($tx->component, $tx->paymentarea, (int)$tx->itemid, $paymentid, (int)$tx->userid);
                }
                return ['synced' => true, 'status' => 'paid', 'message' => 'Payment confirmed via Duitku Status API'];
            }

            if ($statuscode === '02') {
                $tx->status = 'failed';
                $DB->update_record('paygw_payidduitku', $tx);
                if ($tx->component === 'local_payid' && class_exists('\local_payid\order_manager')) {
                    \local_payid\order_manager::update_status((int)$tx->itemid, 'failed', 'payidduitku');
                }
                return ['synced' => true, 'status' => 'failed', 'message' => 'Transaction failed/cancelled'];
            }

            $DB->update_record('paygw_payidduitku', $tx);
            return ['synced' => false, 'status' => $tx->status, 'message' => 'Still pending (code ' . $statuscode . ')'];
        } finally {
            $lock->release();
        }
    }

    /**
     * Sync latest Duitku transaction(s) for a Moodle component item.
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
        $txs = $DB->get_records('paygw_payidduitku', [
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
        ], 'id DESC', '*', 0, 3);

        $last = ['synced' => false, 'status' => 'pending', 'message' => 'No Duitku transaction found'];
        foreach ($txs as $tx) {
            $res = self::check_and_sync_transaction($tx->merchant_order_id);
            $last = $res;
            if ($res['status'] === 'paid') {
                return $res;
            }
        }
        return $last;
    }
}
