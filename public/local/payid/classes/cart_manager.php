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
 * Persistent Shopping Cart manager for local_payid.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid;

defined('MOODLE_INTERNAL') || die();

/**
 * Manages user shopping cart items and checkout totals.
 */
class cart_manager {

    /**
     * Add a product to the user's shopping cart.
     *
     * @param int $userid
     * @param int $productid
     * @return bool
     */
    public static function add_item(int $userid, int $productid): bool {
        global $DB;

        $product = catalog_manager::get_product($productid);
        if (!$product || $product->status !== 'active') {
            throw new \moodle_exception('productnotavailable', 'local_payid');
        }
        if ((string)($product->purchase_mode ?? 'one_time') === 'subscription') {
            throw new \moodle_exception('subscriptiononlyproduct', 'local_payid');
        }
        if (catalog_manager::is_sold_out($product)) {
            throw new \moodle_exception('productsoldout', 'local_payid');
        }
        if (catalog_manager::user_owns_product($userid, $product)) {
            throw new \moodle_exception('productalreadyowned', 'local_payid');
        }

        $now = time();
        $existing = $DB->get_record('local_payid_cart', ['userid' => $userid, 'productid' => $productid]);
        if ($existing) {
            $existing->timemodified = $now;
            $DB->update_record('local_payid_cart', $existing);
            return true;
        }

        $DB->insert_record('local_payid_cart', (object)[
            'userid' => $userid,
            'productid' => $productid,
            'quantity' => 1,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        return true;
    }

    /**
     * Remove a product from the user's cart.
     *
     * @param int $userid
     * @param int $productid
     */
    public static function remove_item(int $userid, int $productid): void {
        global $DB;
        $DB->delete_records('local_payid_cart', ['userid' => $userid, 'productid' => $productid]);
    }

    /**
     * Clear all items from the user's cart.
     *
     * @param int $userid
     */
    public static function clear_cart(int $userid): void {
        global $DB;
        $DB->delete_records('local_payid_cart', ['userid' => $userid]);
    }

    /**
     * Count active items in user's cart.
     *
     * @param int $userid
     * @return int
     */
    public static function get_cart_count(int $userid): int {
        global $DB;
        if (during_initial_install() || !$DB->get_manager()->table_exists('local_payid_cart')) {
            return 0;
        }
        $sql = "SELECT COUNT(c.id)
                  FROM {local_payid_cart} c
                  JOIN {local_payid_products} p ON p.id = c.productid
                 WHERE c.userid = :userid AND p.status = :status";
        return (int)$DB->count_records_sql($sql, ['userid' => $userid, 'status' => 'active']);
    }

    /**
     * Get detailed items in user's cart.
     *
     * @param int $userid
     * @return array
     */
    public static function get_cart_items(int $userid): array {
        global $DB;

        $sql = "SELECT c.id AS cartid, c.quantity, p.*
                  FROM {local_payid_cart} c
                  JOIN {local_payid_products} p ON p.id = c.productid
                 WHERE c.userid = :userid AND p.status = :status
              ORDER BY c.timecreated ASC";
        $items = $DB->get_records_sql($sql, ['userid' => $userid, 'status' => 'active']);
        foreach ($items as $item) {
            $item->courses = catalog_manager::get_product_courses((int)$item->id);
        }
        return $items;
    }

    /**
     * Calculate cart subtotal, coupon discount, and final total.
     *
     * @param int $userid
     * @param string $couponcode Optional coupon code
     * @return array{items: array, subtotal: float, discount: float, total: float, currency: string, accountid: int, coupon: ?\stdClass, couponerror: ?string}
     */
    public static function calculate_totals(int $userid, string $couponcode = ''): array {
        $items = self::get_cart_items($userid);
        $subtotal = 0.0;
        $currency = 'IDR';
        $accountid = 0;

        foreach ($items as $item) {
            $subtotal += ((float)$item->price * (int)$item->quantity);
            $currency = $item->currency ?: 'IDR';
            if ($accountid === 0 && !empty($item->accountid)) {
                $accountid = (int)$item->accountid;
            }
        }

        $discount = 0.0;
        $coupon = null;
        $couponerror = null;

        if (trim($couponcode) !== '' && !empty($items)) {
            $result = coupon_manager::validate_and_calculate($couponcode, $userid, $items, $subtotal);
            if ($result['valid']) {
                $discount = $result['discount'];
                $coupon = $result['coupon'];
            } else {
                $couponerror = $result['error'];
            }
        }

        $net = max(0.0, round($subtotal - $discount, 2));
        $tax = catalog_manager::calculate_tax($net);

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax_rate' => $tax['rate'],
            'tax_amount' => $tax['amount'],
            'tax_label' => $tax['label'],
            'total' => $tax['total'],
            'currency' => $currency,
            'accountid' => $accountid,
            'coupon' => $coupon,
            'couponerror' => $couponerror,
        ];
    }
}
