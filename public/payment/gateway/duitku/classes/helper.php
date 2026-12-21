<?php
namespace paygw_duitku;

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

    public static function create_invoice(
        string $component,
        string $paymentarea,
        int $itemid,
        string $description,
        \stdClass $user
    ): array {
        global $DB;

        $config = payment_helper::get_gateway_configuration($component, $paymentarea, $itemid, 'duitku');
        $payable = payment_helper::get_payable($component, $paymentarea, $itemid);
        $surcharge = payment_helper::get_gateway_surcharge('duitku');
        $amount = (int)round(payment_helper::get_rounded_cost($payable->get_amount(), $payable->get_currency(), $surcharge));

        $merchantcode = (string)($config['merchantcode'] ?? '');
        $apikey = (string)($config['apikey'] ?? '');
        $merchantorderid = 'DTK-' . $itemid . '-' . time() . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        $callbackurl = (new \moodle_url('/payment/gateway/duitku/webhook.php'))->out(false);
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
            'phoneNumber' => $user->phone1 ?: '08000000000',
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
            throw new \moodle_exception('apierror', 'paygw_duitku', '', $err);
        }

        $now = time();
        $DB->insert_record('paygw_duitku', (object)[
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
            \local_payid\order_manager::update_status($itemid, 'waiting_payment', 'duitku');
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

        $lockfactory = \core\lock\lock_config::get_lock_factory('paygw_duitku');
        $lock = $lockfactory->get_lock('dtk_' . sha1($merchantorderid), 15);
        if (!$lock) {
            return ['httpcode' => 503, 'message' => 'Busy'];
        }

        try {
            $tx = $DB->get_record('paygw_duitku', ['merchant_order_id' => $merchantorderid]);
            if (!$tx) {
                return ['httpcode' => 404, 'message' => 'Transaction not found'];
            }

            $config = payment_helper::get_gateway_configuration($tx->component, $tx->paymentarea, (int)$tx->itemid, 'duitku');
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
                        'duitku'
                    );
                    $tx->paymentid = $paymentid;
                    $tx->status = 'paid';
                    $DB->update_record('paygw_duitku', $tx);
                    payment_helper::deliver_order($tx->component, $tx->paymentarea, (int)$tx->itemid, $paymentid, (int)$tx->userid);
                }
                return ['httpcode' => 200, 'message' => 'OK'];
            }

            $tx->status = 'failed';
            $DB->update_record('paygw_duitku', $tx);
            if ($tx->component === 'local_payid' && class_exists('\local_payid\order_manager')) {
                \local_payid\order_manager::update_status((int)$tx->itemid, 'failed', 'duitku');
            }

            return ['httpcode' => 200, 'message' => 'OK'];
        } finally {
            $lock->release();
        }
    }
}
