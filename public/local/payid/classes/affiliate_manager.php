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
 * Affiliate & Referral Tracking Manager for local_payid.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid;

defined('MOODLE_INTERNAL') || die();

/**
 * Manages referral code capture, affiliate partners, and commission accounting.
 */
class affiliate_manager {

    /**
     * Capture ?ref=CODE query parameter into session for attribution at checkout.
     */
    public static function capture_referral_from_request(): void {
        global $SESSION, $DB;
        $ref = optional_param('ref', '', PARAM_ALPHANUMEXT);
        if ($ref === '') {
            return;
        }
        $code = strtoupper(trim($ref));
        if ($DB->record_exists('local_payid_affiliates', ['code' => $code, 'enabled' => 1])) {
            $SESSION->payid_ref_code = $code;
        }
    }

    /**
     * Resolve active affiliate ID for a buyer (blocking self-referrals).
     *
     * @param int $buyerid
     * @return int Affiliate ID or 0
     */
    public static function resolve_affiliate_for_buyer(int $buyerid): int {
        global $SESSION, $DB;
        $code = $SESSION->payid_ref_code ?? '';
        if ($code === '') {
            return 0;
        }
        $aff = $DB->get_record('local_payid_affiliates', ['code' => $code, 'enabled' => 1]);
        if (!$aff || (int)$aff->userid === $buyerid) {
            return 0;
        }
        return (int)$aff->id;
    }

    /**
     * Record earned commission when an attributed order is marked paid (idempotent).
     *
     * @param \stdClass $order
     */
    public static function record_commission_for_order(\stdClass $order): void {
        global $DB;
        if (empty($order->affiliate_id) || (float)$order->total_amount <= 0) {
            return;
        }
        if ($DB->record_exists('local_payid_commissions', ['orderid' => $order->id])) {
            return;
        }
        $aff = $DB->get_record('local_payid_affiliates', ['id' => $order->affiliate_id, 'enabled' => 1]);
        if (!$aff) {
            return;
        }
        $base = max(0.0, (float)$order->subtotal - (float)$order->discount_amount);
        $commission = round($base * ((float)$aff->commission_rate / 100.0), 2);
        if ($commission <= 0) {
            return;
        }
        $now = time();
        $DB->insert_record('local_payid_commissions', (object)[
            'affiliate_id' => (int)$aff->id,
            'orderid' => (int)$order->id,
            'order_amount' => $base,
            'commission_amount' => $commission,
            'status' => 'pending',
            'timepaid' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
    }

    /**
     * Cancel affiliate commission when an order is refunded.
     *
     * @param int $orderid
     */
    public static function cancel_commission_for_order(int $orderid): void {
        global $DB;
        $DB->set_field('local_payid_commissions', 'status', 'cancelled', ['orderid' => $orderid]);
        $DB->set_field('local_payid_commissions', 'timemodified', time(), ['orderid' => $orderid]);
    }
}
