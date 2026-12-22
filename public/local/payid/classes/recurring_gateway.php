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
 * Native Recurring Gateway Adapter for Midtrans Subscription API & Xendit Recurring API.
 *
 * Provides optional auto-debit recurring integration when enabled by admin,
 * with automatic fallback to Managed Renewal invoicing for QRIS/VA/Tripay/Duitku/DOKU.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid;

defined('MOODLE_INTERNAL') || die();

/**
 * Native recurring billing adapter for Midtrans and Xendit.
 */
class recurring_gateway {

    /**
     * Check whether native auto-debit recurring is enabled and configured for a gateway.
     *
     * @param string $gateway 'midtrans' or 'xendit'
     * @param int $accountid
     * @return bool
     */
    public static function is_available(string $gateway, int $accountid): bool {
        if (!get_config('local_payid', 'sub_enable_autodebit')) {
            return false;
        }
        if (!in_array($gateway, ['midtrans', 'xendit'], true) || $accountid <= 0) {
            return false;
        }
        $cfg = self::get_gateway_config($gateway, $accountid);
        if (!$cfg) {
            return false;
        }
        if ($gateway === 'xendit') {
            return !empty($cfg->secretkey);
        }
        return !empty($cfg->serverkey);
    }

    /**
     * Load payment gateway configuration for a given payment account.
     *
     * @param string $gateway
     * @param int $accountid
     * @return \stdClass|null
     */
    protected static function get_gateway_config(string $gateway, int $accountid): ?\stdClass {
        global $DB;
        $record = $DB->get_record('payment_gateways', [
            'accountid' => $accountid,
            'gateway' => $gateway,
            'enabled' => 1,
        ]);
        if (!$record || empty($record->config)) {
            return null;
        }
        $decoded = json_decode($record->config);
        return is_object($decoded) ? $decoded : null;
    }

    /**
     * Create a Xendit Recurring Plan (v2 /recurring/plans) for auto-debit billing.
     * Returns ['gateway_sub_id' => ..., 'action_url' => ...] or null on failure.
     *
     * @param \stdClass $sub
     * @param \stdClass $plan
     * @param \stdClass $user
     * @return array|null
     */
    public static function create_xendit_recurring(\stdClass $sub, \stdClass $plan, \stdClass $user): ?array {
        $cfg = self::get_gateway_config('xendit', (int)$plan->accountid);
        if (!$cfg || empty($cfg->secretkey)) {
            return null;
        }

        $intervalmap = ['day' => 'DAY', 'week' => 'WEEK', 'month' => 'MONTH', 'year' => 'YEAR'];
        $interval = $intervalmap[$plan->billing_interval] ?? 'MONTH';
        $referenceid = 'PAYID-SUB-' . $sub->id . '-' . time();
        $returnurl = (new \moodle_url('/local/payid/subscriptions.php', ['autodebit' => 'success']))->out(false);
        $failurl = (new \moodle_url('/local/payid/subscriptions.php', ['autodebit' => 'failed']))->out(false);

        $payload = [
            'reference_id' => $referenceid,
            'customer_id' => $sub->gateway_customer_id ?: ('moodle_user_' . $user->id),
            'recurring_action' => 'PAYMENT',
            'currency' => $plan->currency ?: 'IDR',
            'amount' => (int)round((float)$plan->price),
            'schedule' => [
                'reference_id' => 'SCH-' . $referenceid,
                'interval' => $interval,
                'interval_count' => max(1, (int)$plan->billing_interval_count),
                'anchor_date' => gmdate('Y-m-d\TH:i:s\Z', max(time() + 300, (int)$sub->current_period_end)),
                'retry_interval' => 'DAY',
                'retry_interval_count' => 1,
                'total_retry' => max(1, (int)$plan->grace_days),
            ],
            'notification_config' => [
                'recurring_created' => ['EMAIL'],
                'recurring_succeeded' => ['EMAIL'],
                'recurring_failed' => ['EMAIL'],
            ],
            'success_return_url' => $returnurl,
            'failure_return_url' => $failurl,
            'description' => $plan->name,
        ];

        $resp = self::http_request(
            'POST',
            'https://api.xendit.co/recurring/plans',
            $payload,
            ['Authorization: Basic ' . base64_encode($cfg->secretkey . ':')]
        );

        if (!$resp || empty($resp['id'])) {
            return null;
        }

        $actionurl = '';
        if (!empty($resp['actions']) && is_array($resp['actions'])) {
            foreach ($resp['actions'] as $act) {
                if (!empty($act['url'])) {
                    $actionurl = $act['url'];
                    break;
                }
            }
        }

        return [
            'gateway' => 'xendit',
            'gateway_sub_id' => (string)$resp['id'],
            'action_url' => $actionurl,
        ];
    }

    /**
     * Cancel an active native recurring subscription at Midtrans or Xendit.
     *
     * @param \stdClass $sub
     * @param \stdClass $plan
     * @return bool
     */
    public static function cancel_native_recurring(\stdClass $sub, \stdClass $plan): bool {
        if (empty($sub->gateway_sub_id) || empty($sub->gateway)) {
            return false;
        }
        $cfg = self::get_gateway_config((string)$sub->gateway, (int)$plan->accountid);
        if (!$cfg) {
            return false;
        }

        if ($sub->gateway === 'xendit' && !empty($cfg->secretkey)) {
            $resp = self::http_request(
                'POST',
                'https://api.xendit.co/recurring/plans/' . rawurlencode($sub->gateway_sub_id) . '/deactivate',
                [],
                ['Authorization: Basic ' . base64_encode($cfg->secretkey . ':')]
            );
            return !empty($resp);
        }

        if ($sub->gateway === 'midtrans' && !empty($cfg->serverkey)) {
            $base = (($cfg->environment ?? 'sandbox') === 'production')
                ? 'https://api.midtrans.com'
                : 'https://api.sandbox.midtrans.com';
            $resp = self::http_request(
                'POST',
                $base . '/v1/subscriptions/' . rawurlencode($sub->gateway_sub_id) . '/disable',
                [],
                ['Authorization: Basic ' . base64_encode($cfg->serverkey . ':')]
            );
            return !empty($resp);
        }

        return false;
    }

    /**
     * Handle an incoming native recurring charge webhook (Midtrans or Xendit)
     * to automatically record a paid renewal order and extend the subscription cycle.
     *
     * @param string $gateway
     * @param string $gatewaysubid
     * @param float $amount
     * @param string $externalref
     * @return bool
     */
    public static function handle_recurring_cycle_paid(
        string $gateway,
        string $gatewaysubid,
        float $amount,
        string $externalref = ''
    ): bool {
        global $DB;

        $sub = $DB->get_record('local_payid_subscriptions', [
            'gateway' => $gateway,
            'gateway_sub_id' => $gatewaysubid,
        ]);
        if (!$sub) {
            return false;
        }

        $plan = subscription_manager::get_plan((int)$sub->planid);
        if (!$plan) {
            return false;
        }

        $order = subscription_manager::create_subscription_order(
            (int)$sub->userid,
            (int)$plan->id,
            '',
            true,
            (int)$sub->id,
            'autodebit'
        );

        if ($externalref !== '') {
            $DB->set_field('local_payid_orders', 'notes', "Auto-debit {$gateway}: {$externalref}", ['id' => $order->id]);
        }

        return order_manager::deliver_order((int)$order->id, 0, (int)$sub->userid, $gateway);
    }

    /**
     * Execute JSON HTTP request via Moodle curl.
     *
     * @param string $method
     * @param string $url
     * @param array $payload
     * @param array $headers
     * @return array|null
     */
    protected static function http_request(string $method, string $url, array $payload, array $headers): ?array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $curl = new \curl();
        $headers[] = 'Content-Type: application/json';
        $headers[] = 'Accept: application/json';
        $curl->setHeader($headers);

        $body = empty($payload) ? '{}' : json_encode($payload);
        $raw = ($method === 'POST') ? $curl->post($url, $body) : $curl->get($url);
        $info = $curl->get_info();
        $code = (int)($info['http_code'] ?? 0);

        if ($code < 200 || $code >= 300 || empty($raw)) {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }
}
