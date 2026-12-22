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

        // Handle native Xendit Recurring API v2 cycle succeeded webhook.
        if (($data['event'] ?? '') === 'recurring.cycle.succeeded' && !empty($data['data']['plan_id'])
            && class_exists('\local_payid\recurring_gateway')) {
            $planid = (string)$data['data']['plan_id'];
            $sub = $DB->get_record('local_payid_subscriptions', [
                'gateway' => 'xendit',
                'gateway_sub_id' => $planid,
            ]);
            if (!$sub) {
                return ['httpcode' => 404, 'message' => 'Subscription not found'];
            }
            $plan = $DB->get_record('local_payid_plans', ['id' => $sub->planid]);
            $gwrec = $plan ? $DB->get_record('payment_gateways', [
                'accountid' => (int)$plan->accountid,
                'gateway' => 'xendit',
                'enabled' => 1,
            ]) : null;
            $gwcfg = ($gwrec && !empty($gwrec->config)) ? (json_decode($gwrec->config, true) ?: []) : [];
            $expectedtoken = (string)($gwcfg['callbacktoken'] ?? '');
            if ($expectedtoken === '' || !hash_equals($expectedtoken, $receivedtoken)) {
                return ['httpcode' => 403, 'message' => 'Invalid callback token'];
            }
            \local_payid\recurring_gateway::handle_recurring_cycle_paid(
                'xendit',
                $planid,
                (float)($data['data']['amount'] ?? 0),
                (string)($data['data']['id'] ?? '')
            );
            return ['httpcode' => 200, 'message' => 'OK'];
        }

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

    /**
     * Actively query Xendit Invoice API (GET /v2/invoices/{id}) and sync payment & enrolment.
     *
     * @param string $externalid
     * @return array{synced: bool, status: string, message: string}
     */
    public static function check_and_sync_transaction(string $externalid): array {
        global $DB;

        $lockfactory = \core\lock\lock_config::get_lock_factory('paygw_xendit');
        $lock = $lockfactory->get_lock('xnd_' . sha1($externalid), 15);
        if (!$lock) {
            return ['synced' => false, 'status' => 'busy', 'message' => 'Lock busy'];
        }

        try {
            $tx = $DB->get_record('paygw_xendit', ['external_id' => $externalid]);
            if (!$tx || empty($tx->xendit_invoice_id)) {
                return ['synced' => false, 'status' => 'not_found', 'message' => 'Invoice not found'];
            }
            if ((int)$tx->paymentid > 0 && $tx->status === 'paid') {
                return ['synced' => true, 'status' => 'paid', 'message' => 'Already paid'];
            }

            $config = payment_helper::get_gateway_configuration($tx->component, $tx->paymentarea, (int)$tx->itemid, 'xendit');
            $url = self::API_URL . '/' . rawurlencode($tx->xendit_invoice_id);

            $client = new http_client();
            $response = $client->get($url, [
                'headers' => [
                    'Accept' => 'application/json',
                    'Authorization' => 'Basic ' . base64_encode(($config['secretkey'] ?? '') . ':'),
                ],
                'http_errors' => false,
            ]);

            $httpcode = $response->getStatusCode();
            $data = json_decode((string)$response->getBody(), true);
            if ($httpcode < 200 || $httpcode >= 300 || !is_array($data)) {
                return ['synced' => false, 'status' => $tx->status, 'message' => 'Xendit HTTP ' . $httpcode];
            }

            $status = strtoupper((string)($data['status'] ?? ''));
            $tx->payment_channel = (string)($data['payment_channel'] ?? ($data['payment_method'] ?? $tx->payment_channel));
            $tx->raw_notification = json_encode($data);
            $tx->timemodified = time();

            $paidamount = (float)($data['paid_amount'] ?? ($data['amount'] ?? 0));
            if (in_array($status, ['PAID', 'SETTLED'], true) && $paidamount >= (float)$tx->amount) {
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
                return ['synced' => true, 'status' => 'paid', 'message' => 'Payment confirmed via Xendit API'];
            }

            if ($status === 'EXPIRED') {
                $tx->status = 'expired';
                $DB->update_record('paygw_xendit', $tx);
                if ($tx->component === 'local_payid' && class_exists('\local_payid\order_manager')) {
                    \local_payid\order_manager::update_status((int)$tx->itemid, 'expired', 'xendit');
                }
                return ['synced' => true, 'status' => 'expired', 'message' => 'Invoice expired'];
            }

            $DB->update_record('paygw_xendit', $tx);
            return ['synced' => false, 'status' => strtolower($status ?: $tx->status), 'message' => 'Still ' . ($status ?: 'PENDING')];
        } finally {
            $lock->release();
        }
    }

    /**
     * Sync latest Xendit invoice(s) for a Moodle component item.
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
        $txs = $DB->get_records('paygw_xendit', [
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
        ], 'id DESC', '*', 0, 3);

        $last = ['synced' => false, 'status' => 'pending', 'message' => 'No Xendit invoice found'];
        foreach ($txs as $tx) {
            $res = self::check_and_sync_transaction($tx->external_id);
            $last = $res;
            if ($res['status'] === 'paid') {
                return $res;
            }
        }
        return $last;
    }
}
