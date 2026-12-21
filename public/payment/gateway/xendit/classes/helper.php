<?php
namespace paygw_xendit;

use core\http_client;
use core_payment\helper as payment_helper;

defined('MOODLE_INTERNAL') || die();

/**
 * Handles Xendit XenInvoice API calls and webhook verification.
 */
class helper {

    private const API_URL = 'https://api.xendit.co/v2/invoices';

    public static function create_invoice(
        string $component,
        string $paymentarea,
        int $itemid,
        string $description,
        \stdClass $user
    ): array {
        global $DB;

        $config = payment_helper::get_gateway_configuration($component, $paymentarea, $itemid, 'xendit');
        $payable = payment_helper::get_payable($component, $paymentarea, $itemid);
        $surcharge = payment_helper::get_gateway_surcharge('xendit');
        $amount = (int)round(payment_helper::get_rounded_cost($payable->get_amount(), $payable->get_currency(), $surcharge));

        $externalid = 'XND-' . $itemid . '-' . time() . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        $successurl = payment_helper::get_success_url($component, $paymentarea, $itemid)->out(false);
        $failureurl = (new \moodle_url('/local/payid/orders.php'))->out(false);
        $duration = max(900, (int)($config['invoice_duration'] ?? 86400));

        $payload = [
            'external_id' => $externalid,
            'amount' => $amount,
            'currency' => $payable->get_currency(),
            'payer_email' => $user->email,
            'description' => \core_text::substr(strip_tags($description), 0, 255),
            'invoice_duration' => $duration,
            'success_redirect_url' => $successurl,
            'failure_redirect_url' => $failureurl,
            'customer' => [
                'given_names' => $user->firstname,
                'surname' => $user->lastname,
                'email' => $user->email,
            ],
        ];

        if (!empty($config['payment_methods'])) {
            $methods = array_values(array_filter(array_map('trim', explode(',', strtoupper((string)$config['payment_methods'])))));
            if (!empty($methods)) {
                $payload['payment_methods'] = $methods;
            }
        }

        $client = new http_client();
        $response = $client->post(self::API_URL, [
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'Authorization' => 'Basic ' . base64_encode(($config['secretkey'] ?? '') . ':'),
            ],
            'json' => $payload,
            'http_errors' => false,
        ]);

        $statuscode = $response->getStatusCode();
        $body = json_decode((string)$response->getBody(), true);
        if ($statuscode < 200 || $statuscode >= 300 || empty($body['invoice_url'])) {
            $err = $body['message'] ?? ('HTTP ' . $statuscode);
            throw new \moodle_exception('apierror', 'paygw_xendit', '', $err);
        }

        $now = time();
        $DB->insert_record('paygw_xendit', (object)[
            'paymentid' => 0,
            'accountid' => $payable->get_account_id(),
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
            'userid' => (int)$user->id,
            'external_id' => $externalid,
            'xendit_invoice_id' => $body['id'] ?? '',
            'invoice_url' => $body['invoice_url'],
            'amount' => $amount,
            'currency' => $payable->get_currency(),
            'status' => 'pending',
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        if ($component === 'local_payid' && class_exists('\local_payid\order_manager')) {
            \local_payid\order_manager::update_status($itemid, 'waiting_payment', 'xendit');
        }

        return [
            'redirecturl' => $body['invoice_url'],
            'externalid' => $externalid,
        ];
    }

    public static function handle_webhook(array $data, string $receivedtoken): array {
        global $DB;

        $externalid = (string)($data['external_id'] ?? '');
        if ($externalid === '') {
            return ['httpcode' => 400, 'message' => 'Missing external_id'];
        }

        $lockfactory = \core\lock\lock_config::get_lock_factory('paygw_xendit');
        $lock = $lockfactory->get_lock('xnd_' . sha1($externalid), 15);
        if (!$lock) {
            return ['httpcode' => 503, 'message' => 'Busy'];
        }

        try {
            $tx = $DB->get_record('paygw_xendit', ['external_id' => $externalid]);
            if (!$tx) {
                return ['httpcode' => 404, 'message' => 'Invoice not found'];
            }

            $config = payment_helper::get_gateway_configuration($tx->component, $tx->paymentarea, (int)$tx->itemid, 'xendit');
            $expectedtoken = (string)($config['callbacktoken'] ?? '');
            if ($expectedtoken === '' || !hash_equals($expectedtoken, $receivedtoken)) {
                return ['httpcode' => 403, 'message' => 'Invalid callback token'];
            }
            if (!empty($tx->xendit_invoice_id) && !empty($data['id']) && !hash_equals((string)$tx->xendit_invoice_id, (string)$data['id'])) {
                return ['httpcode' => 403, 'message' => 'Invoice ID mismatch'];
            }
            $paidamount = (float)($data['paid_amount'] ?? ($data['amount'] ?? 0));
            if ($paidamount > 0 && $paidamount < (float)$tx->amount) {
                return ['httpcode' => 400, 'message' => 'Amount mismatch'];
            }

            $status = strtoupper((string)($data['status'] ?? ''));
            $tx->payment_channel = (string)($data['payment_channel'] ?? ($data['payment_method'] ?? ''));
            $tx->raw_notification = json_encode($data);
            $tx->timemodified = time();

            if (in_array($status, ['PAID', 'SETTLED'], true)) {
                if ((int)$tx->paymentid === 0) {
                    $paymentid = payment_helper::save_payment(
                        (int)$tx->accountid,
                        $tx->component,
                        $tx->paymentarea,
                        (int)$tx->itemid,
                        (int)$tx->userid,
                        (float)$tx->amount,
                        $tx->currency,
                        'xendit'
                    );
                    $tx->paymentid = $paymentid;
                    $tx->status = 'paid';
                    $DB->update_record('paygw_xendit', $tx);
                    payment_helper::deliver_order($tx->component, $tx->paymentarea, (int)$tx->itemid, $paymentid, (int)$tx->userid);
                }
                return ['httpcode' => 200, 'message' => 'OK'];
            }

            if ($status === 'EXPIRED') {
                $tx->status = 'expired';
                $DB->update_record('paygw_xendit', $tx);
                if ($tx->component === 'local_payid' && class_exists('\local_payid\order_manager')) {
                    \local_payid\order_manager::update_status((int)$tx->itemid, 'expired', 'xendit');
                }
            }

            return ['httpcode' => 200, 'message' => 'OK'];
        } finally {
            $lock->release();
        }
    }
}
