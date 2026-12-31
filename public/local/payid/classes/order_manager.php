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
 * Order, Invoice & Fulfilment Manager for local_payid.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid;

defined('MOODLE_INTERNAL') || die();

/**
 * Manages checkout order creation, idempotent fulfilment, and revocation.
 */
class order_manager {

    /**
     * Generate a unique sequential invoice/order number (e.g. INV-202612-00001).
     *
     * @return string
     */
    public static function generate_order_number(): string {
        global $DB;
        $prefix = strtoupper(trim((string)get_config('local_payid', 'invoiceprefix'))) ?: 'INV';
        $ym = date('Ym');
        $pattern = "{$prefix}-{$ym}-%";
        $count = $DB->count_records_select(
            'local_payid_orders',
            $DB->sql_like('order_number', ':pat'),
            ['pat' => $pattern]
        );
        $seq = $count + 1;
        while (true) {
            $candidate = sprintf('%s-%s-%05d', $prefix, $ym, $seq);
            if (!$DB->record_exists('local_payid_orders', ['order_number' => $candidate])) {
                return $candidate;
            }
            $seq++;
        }
    }

    /**
     * Create an order from the user's current shopping cart.
     *
     * @param int $userid
     * @param string $couponcode
     * @return \stdClass Created order record
     */
    public static function create_order_from_cart(
        int $userid,
        string $couponcode = '',
        string $buyercompany = '',
        string $buyernpwp = ''
    ): \stdClass {
        global $DB;

        $calc = cart_manager::calculate_totals($userid, $couponcode);
        if (empty($calc['items'])) {
            throw new \moodle_exception('cartempty', 'local_payid');
        }
        if ($calc['couponerror'] !== null) {
            throw new \moodle_exception('invalidcoupon', 'local_payid', '', $calc['couponerror']);
        }
        if ($calc['total'] > 0 && empty($calc['accountid'])) {
            throw new \moodle_exception('noaccountconfigured', 'local_payid');
        }

        // Verify all paid items share the same payment account and are not already owned.
        foreach ($calc['items'] as $item) {
            if (catalog_manager::is_sold_out($item)) {
                throw new \moodle_exception('productsoldout', 'local_payid');
            }
            if (catalog_manager::user_owns_product($userid, $item)) {
                throw new \moodle_exception('productalreadyowned', 'local_payid');
            }
            if ($calc['total'] > 0 && !empty($item->accountid) && (int)$item->accountid !== $calc['accountid']) {
                throw new \moodle_exception('mixedpaymentaccounts', 'local_payid');
            }
        }

        $now = time();
        $expiryhours = max(1, (int)get_config('local_payid', 'orderexpiryhours') ?: 24);
        $transaction = $DB->start_delegated_transaction();

        $order = (object)[
            'order_number' => self::generate_order_number(),
            'userid' => $userid,
            'accountid' => $calc['accountid'],
            'subtotal' => $calc['subtotal'],
            'discount_amount' => $calc['discount'],
            'tax_rate' => $calc['tax_rate'] ?? 0,
            'tax_amount' => $calc['tax_amount'] ?? 0,
            'total_amount' => $calc['total'],
            'currency' => $calc['currency'],
            'couponid' => $calc['coupon'] ? (int)$calc['coupon']->id : 0,
            'order_type' => 'personal',
            'seat_batch_id' => null,
            'buyer_company' => trim($buyercompany),
            'buyer_npwp' => trim($buyernpwp),
            'affiliate_id' => affiliate_manager::resolve_affiliate_for_buyer($userid),
            'status' => 'pending',
            'paymentid' => 0,
            'gateway' => '',
            'notes' => '',
            'timepaid' => 0,
            'timeexpired' => $now + ($expiryhours * HOURSECS),
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $order->id = (int)$DB->insert_record('local_payid_orders', $order);

        foreach ($calc['items'] as $item) {
            $durationseconds = catalog_manager::duration_to_seconds(
                (int)$item->duration_value,
                (string)$item->duration_unit
            );
            $DB->insert_record('local_payid_order_items', (object)[
                'orderid' => $order->id,
                'productid' => (int)$item->id,
                'product_name' => $item->name,
                'product_type' => $item->type,
                'price' => (float)$item->price,
                'duration_seconds' => $durationseconds,
                'quantity' => (int)$item->quantity,
            ]);
        }

        // Clear cart after order snapshot is persisted.
        cart_manager::clear_cart($userid);

        $transaction->allow_commit();

        // Trigger Moodle core event.
        \local_payid\event\order_created::create([
            'objectid' => $order->id,
            'context' => \context_system::instance(),
            'userid' => $userid,
        ])->trigger();

        // If 100% discounted (total == 0), deliver immediately without payment gateway.
        if ((float)$order->total_amount <= 0.0) {
            self::deliver_order($order->id, 0, $userid, 'free');
            $order = $DB->get_record('local_payid_orders', ['id' => $order->id], '*', MUST_EXIST);
        } else {
            notifier::send_order_created($order);
        }

        return $order;
    }

    /**
     * Create a Corporate Bulk Seat order (auto-generates single-use seat vouchers when paid).
     *
     * @param int $userid
     * @param int $productid
     * @param int $seats
     * @param string $buyercompany
     * @param string $buyernpwp
     * @return \stdClass
     */
    public static function create_corporate_seats_order(
        int $userid,
        int $productid,
        int $seats,
        string $buyercompany = '',
        string $buyernpwp = '',
        string $couponcode = ''
    ): \stdClass {
        global $DB;

        $seats = max(2, min(500, $seats));
        $product = catalog_manager::get_product($productid, MUST_EXIST);
        if ($product->status !== 'active') {
            throw new \moodle_exception('productnotavailable', 'local_payid');
        }
        if ((string)($product->purchase_mode ?? 'one_time') === 'subscription') {
            throw new \moodle_exception('subscriptiononlyproduct', 'local_payid');
        }
        if (empty($product->accountid) && (float)$product->price > 0) {
            throw new \moodle_exception('noaccountconfigured', 'local_payid');
        }

        $subtotal = round((float)$product->price * $seats, 2);
        $discount = 0.0;
        $couponid = 0;
        if (trim($couponcode) !== '') {
            $virtualitem = clone $product;
            $virtualitem->quantity = $seats;
            $cres = coupon_manager::validate_and_calculate($couponcode, $userid, [$virtualitem], $subtotal);
            if (!$cres['valid']) {
                throw new \moodle_exception('invalidcoupon', 'local_payid', '', $cres['error']);
            }
            $discount = $cres['discount'];
            $couponid = (int)$cres['coupon']->id;
        }
        $net = max(0.0, round($subtotal - $discount, 2));
        $tax = catalog_manager::calculate_tax($net);
        $now = time();
        $expiryhours = max(1, (int)get_config('local_payid', 'orderexpiryhours') ?: 24);

        $transaction = $DB->start_delegated_transaction();
        $order = (object)[
            'order_number' => self::generate_order_number(),
            'userid' => $userid,
            'accountid' => (int)$product->accountid,
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'tax_rate' => $tax['rate'],
            'tax_amount' => $tax['amount'],
            'total_amount' => $tax['total'],
            'currency' => $product->currency ?: 'IDR',
            'couponid' => $couponid,
            'order_type' => 'corporate_seats',
            'seat_batch_id' => null,
            'buyer_company' => trim($buyercompany),
            'buyer_npwp' => trim($buyernpwp),
            'affiliate_id' => affiliate_manager::resolve_affiliate_for_buyer($userid),
            'status' => 'pending',
            'paymentid' => 0,
            'gateway' => '',
            'notes' => "Corporate bulk purchase: {$seats} seats",
            'timepaid' => 0,
            'timeexpired' => $now + ($expiryhours * HOURSECS),
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $order->id = (int)$DB->insert_record('local_payid_orders', $order);

        $durationseconds = catalog_manager::duration_to_seconds((int)$product->duration_value, (string)$product->duration_unit);
        $DB->insert_record('local_payid_order_items', (object)[
            'orderid' => $order->id,
            'productid' => (int)$product->id,
            'product_name' => $product->name . " ({$seats} Seats)",
            'product_type' => $product->type,
            'price' => (float)$product->price,
            'duration_seconds' => $durationseconds,
            'quantity' => $seats,
        ]);
        $transaction->allow_commit();

        \local_payid\event\order_created::create([
            'objectid' => $order->id,
            'context' => \context_system::instance(),
            'userid' => $userid,
        ])->trigger();

        if ((float)$order->total_amount <= 0.0) {
            self::deliver_order($order->id, 0, $userid, 'free');
            $order = $DB->get_record('local_payid_orders', ['id' => $order->id], '*', MUST_EXIST);
        } else {
            notifier::send_order_created($order);
        }

        return $order;
    }

    /**
     * Assert that an order exists, belongs to the user (or manager), and is still payable.
     * Prevents IDOR and payment creation on already-paid or expired orders.
     *
     * @param int $orderid
     * @param int $userid
     * @return \stdClass
     */
    public static function assert_payable_for_user(int $orderid, int $userid): \stdClass {
        global $DB;

        $order = $DB->get_record('local_payid_orders', ['id' => $orderid]);
        if (!$order) {
            throw new \moodle_exception('ordernotfound', 'local_payid');
        }
        $context = \context_system::instance();
        if ((int)$order->userid !== $userid && !has_capability('local/payid:manageorders', $context, $userid)) {
            throw new \moodle_exception('ordernotfound', 'local_payid');
        }
        if (!in_array($order->status, ['pending', 'waiting_payment'], true)) {
            throw new \moodle_exception('ordercannotbepaid', 'local_payid');
        }
        if (!empty($order->timeexpired) && (int)$order->timeexpired < time()) {
            self::update_status($orderid, 'expired');
            throw new \moodle_exception('ordercannotbepaid', 'local_payid');
        }
        return $order;
    }

    /**
     * Get full order details with line items and user info.
     *
     * @param int $orderid
     * @return \stdClass|false
     */
    public static function get_order(int $orderid) {
        global $DB;
        $order = $DB->get_record('local_payid_orders', ['id' => $orderid]);
        if (!$order) {
            return false;
        }
        $order->items = $DB->get_records('local_payid_order_items', ['orderid' => $orderid], 'id ASC');
        $order->enrol_logs = $DB->get_records('local_payid_enrol_logs', ['orderid' => $orderid], 'id ASC');
        return $order;
    }

    /**
     * Deliver an order idempotently: mark paid, enrol/extend user in all courses, notify user.
     *
     * Safe to call multiple times (e.g. concurrent browser callback + server webhook).
     *
     * @param int $orderid
     * @param int $paymentid Core payment table ID (0 for free/manual)
     * @param int $userid
     * @param string $gateway
     * @return bool
     */
    public static function deliver_order(int $orderid, int $paymentid, int $userid, string $gateway = ''): bool {
        global $DB;

        $lockfactory = \core\lock\lock_config::get_lock_factory('local_payid_order');
        $lock = $lockfactory->get_lock('order_' . $orderid, 15);
        if (!$lock) {
            return false;
        }

        try {
            $order = $DB->get_record('local_payid_orders', ['id' => $orderid], '*', MUST_EXIST);

            // Idempotency guard: already delivered!
            if ($order->status === 'paid') {
                return true;
            }

            /** @var \enrol_payid_plugin $enrolplugin */
            $enrolplugin = enrol_get_plugin('payid');
            if (!$enrolplugin) {
                throw new \moodle_exception('enrolpluginmissing', 'local_payid');
            }

            if ($gateway === '' && $paymentid > 0) {
                $gateway = (string)$DB->get_field('payments', 'gateway', ['id' => $paymentid]);
            }

            $now = time();
            $items = $DB->get_records('local_payid_order_items', ['orderid' => $orderid]);

            $transaction = $DB->start_delegated_transaction();

            $enrolledcourses = [];
            $ordertype = $order->order_type ?? 'personal';
            if (in_array($ordertype, ['subscription', 'subscription_renewal', 'subscription_switch'], true)) {
                $enrolledcourses = subscription_manager::activate_or_renew_from_order($order, $gateway);
            } else if ($ordertype === 'corporate_seats') {
                // Auto-generate single-use enrolment vouchers for corporate seat buyers.
                foreach ($items as $item) {
                    $batch = voucher_manager::generate_batch([
                        'prefix' => 'SEAT',
                        'count' => max(1, (int)$item->quantity),
                        'productid' => (int)$item->productid,
                        'courseid' => 0,
                        'duration_value' => 0,
                        'duration_unit' => 'product',
                        'max_uses' => 1,
                        'createdby' => (int)$order->userid,
                        'notes' => 'Order ' . $order->order_number . ($order->buyer_company ? ' - ' . $order->buyer_company : ''),
                    ]);
                    $order->seat_batch_id = $batch['batch_id'];
                }
            } else {
                foreach ($items as $item) {
                    $product = catalog_manager::get_product((int)$item->productid);
                    if (!$product || empty($product->courses)) {
                        continue;
                    }
                    $roleid = !empty($product->roleid) ? (int)$product->roleid : null;
                    $baseDuration = (int)$item->duration_seconds * max(1, (int)$item->quantity);

                    foreach ($product->courses as $course) {
                        $courseduration = !empty($course->duration_override)
                            ? (int)$course->duration_override
                            : $baseDuration;

                        $res = $enrolplugin->enrol_or_extend_user(
                            (int)$course->id,
                            (int)$order->userid,
                            $courseduration,
                            $roleid
                        );

                        $DB->insert_record('local_payid_enrol_logs', (object)[
                            'orderid' => $orderid,
                            'voucherid' => 0,
                            'userid' => (int)$order->userid,
                            'courseid' => (int)$course->id,
                            'timestart' => $res['timestart'],
                            'timeend' => $res['timeend'],
                            'action' => $res['action'],
                            'timecreated' => $now,
                        ]);

                        $courseobj = clone $course;
                        $courseobj->timeend = $res['timeend'];
                        $enrolledcourses[$course->id] = $courseobj;
                    }
                }
            }

            if (!empty($order->couponid)) {
                coupon_manager::mark_used((int)$order->couponid);
            }

            $order->status = 'paid';
            $order->paymentid = $paymentid;
            $order->gateway = $gateway;
            $order->timepaid = $now;
            $order->timemodified = $now;
            $DB->update_record('local_payid_orders', $order);
            affiliate_manager::record_commission_for_order($order);

            $transaction->allow_commit();

            \local_payid\event\order_paid::create([
                'objectid' => $order->id,
                'context' => \context_system::instance(),
                'relateduserid' => (int)$order->userid,
            ])->trigger();

            notifier::send_payment_success($order, array_values($enrolledcourses));

            return true;
        } finally {
            $lock->release();
        }
    }

    /**
     * Update non-paid order status (e.g. waiting_payment, expired, failed, cancelled).
     *
     * @param int $orderid
     * @param string $status
     * @param string $gateway
     */
    public static function update_status(int $orderid, string $status, string $gateway = ''): void {
        global $DB;
        $order = $DB->get_record('local_payid_orders', ['id' => $orderid]);
        if (!$order || $order->status === 'paid') {
            return;
        }
        $order->status = $status;
        if ($gateway !== '') {
            $order->gateway = $gateway;
        }
        $order->timemodified = time();
        $DB->update_record('local_payid_orders', $order);
    }

    /**
     * Actively synchronize payment status across all 5 Indonesian payment gateways
     * that have recorded transactions for this order (handles gateway switching,
     * localhost testing, and delayed webhooks).
     *
     * @param int $orderid
     * @return bool True if order is now paid
     */
    public static function sync_order_payment_status(int $orderid): bool {
        global $DB;

        $order = $DB->get_record('local_payid_orders', ['id' => $orderid]);
        if (!$order) {
            return false;
        }
        if ($order->status === 'paid') {
            return true;
        }
        if (!in_array($order->status, ['pending', 'waiting_payment'], true)) {
            return false;
        }

        $gateways = ['midtrans', 'xendit', 'payidduitku', 'tripay', 'doku'];
        // Prioritize the order's latest selected gateway first.
        if (!empty($order->gateway) && in_array($order->gateway, $gateways, true)) {
            $gateways = array_values(array_unique(array_merge([$order->gateway], $gateways)));
        }

        $dbman = $DB->get_manager();
        foreach ($gateways as $gw) {
            $table = 'paygw_' . $gw;
            $helperclass = '\\paygw_' . $gw . '\\helper';
            if (!$dbman->table_exists($table) || !class_exists($helperclass) || !method_exists($helperclass, 'sync_order_status')) {
                continue;
            }
            if (!$DB->record_exists($table, ['component' => 'local_payid', 'paymentarea' => 'order', 'itemid' => $orderid])) {
                continue;
            }
            try {
                $res = $helperclass::sync_order_status($orderid, 'local_payid', 'order');
                if (($res['status'] ?? '') === 'paid') {
                    return true;
                }
            } catch (\Throwable $e) {
                debugging("local_payid sync failed for {$gw} order #{$orderid}: " . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }

        return $DB->get_field('local_payid_orders', 'status', ['id' => $orderid]) === 'paid';
    }

    /**
     * Refund/revoke an order and suspend enrolled courses for that user.
     *
     * @param int $orderid
     * @param string $reason
     */
    public static function revoke_order(int $orderid, string $reason = ''): void {
        global $DB;
        $order = $DB->get_record('local_payid_orders', ['id' => $orderid], '*', MUST_EXIST);
        /** @var \enrol_payid_plugin $enrolplugin */
        $enrolplugin = enrol_get_plugin('payid');

        $logs = $DB->get_records('local_payid_enrol_logs', ['orderid' => $orderid]);
        $now = time();

        $transaction = $DB->start_delegated_transaction();
        foreach ($logs as $log) {
            if ($enrolplugin) {
                $enrolplugin->suspend_user_course((int)$log->courseid, (int)$order->userid);
            }
            $DB->insert_record('local_payid_enrol_logs', (object)[
                'orderid' => $orderid,
                'voucherid' => 0,
                'userid' => (int)$order->userid,
                'courseid' => (int)$log->courseid,
                'timestart' => 0,
                'timeend' => 0,
                'action' => 'revoke',
                'timecreated' => $now,
            ]);
        }

        $order->status = 'refunded';
        $order->notes = trim(($order->notes ? $order->notes . "\n" : '') . 'Revoked: ' . $reason);
        $order->timemodified = $now;
        $DB->update_record('local_payid_orders', $order);
        affiliate_manager::cancel_commission_for_order($orderid);

        $transaction->allow_commit();

        \local_payid\event\order_refunded::create([
            'objectid' => $order->id,
            'context' => \context_system::instance(),
            'relateduserid' => (int)$order->userid,
        ])->trigger();
    }
}
