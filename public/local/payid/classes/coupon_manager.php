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
 * Discount Coupon manager for local_payid shopping cart.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid;

defined('MOODLE_INTERNAL') || die();

/**
 * Validates and computes cart discount coupons.
 */
class coupon_manager {

    /**
     * Validate a coupon code and calculate discount amount.
     *
     * @param string $code
     * @param int $userid
     * @param array $cartitems
     * @param float $subtotal
     * @return array{valid: bool, discount: float, coupon: ?\stdClass, error: ?string}
     */
    public static function validate_and_calculate(
        string $code,
        int $userid,
        array $cartitems,
        float $subtotal
    ): array {
        global $DB;

        $normalized = strtoupper(trim($code));
        $coupon = $DB->get_record('local_payid_coupons', ['code' => $normalized]);
        if (!$coupon || empty($coupon->enabled)) {
            return ['valid' => false, 'discount' => 0.0, 'coupon' => null, 'error' => get_string('coupon_invalid', 'local_payid')];
        }

        $now = time();
        if (!empty($coupon->valid_from) && $now < (int)$coupon->valid_from) {
            return ['valid' => false, 'discount' => 0.0, 'coupon' => null, 'error' => get_string('coupon_notstarted', 'local_payid')];
        }
        if (!empty($coupon->valid_until) && $now > (int)$coupon->valid_until) {
            return ['valid' => false, 'discount' => 0.0, 'coupon' => null, 'error' => get_string('coupon_expired', 'local_payid')];
        }
        if ((int)$coupon->max_uses > 0 && (int)$coupon->used_count >= (int)$coupon->max_uses) {
            return ['valid' => false, 'discount' => 0.0, 'coupon' => null, 'error' => get_string('coupon_exhausted', 'local_payid')];
        }
        if ((int)$coupon->max_uses_per_user > 0) {
            $useruses = $DB->count_records_select(
                'local_payid_orders',
                "userid = :userid AND couponid = :couponid AND status IN ('paid', 'pending', 'waiting_payment')",
                ['userid' => $userid, 'couponid' => $coupon->id]
            );
            if ($useruses >= (int)$coupon->max_uses_per_user) {
                return ['valid' => false, 'discount' => 0.0, 'coupon' => null, 'error' => get_string('coupon_userlimit', 'local_payid')];
            }
        }

        // Check product restriction.
        $eligibleamount = $subtotal;
        if (!empty($coupon->productid)) {
            $eligibleamount = 0.0;
            foreach ($cartitems as $item) {
                if ((int)$item->id === (int)$coupon->productid) {
                    $eligibleamount += (float)$item->price * (int)$item->quantity;
                }
            }
            if ($eligibleamount <= 0) {
                return ['valid' => false, 'discount' => 0.0, 'coupon' => null, 'error' => get_string('coupon_productmismatch', 'local_payid')];
            }
        }

        if ((float)$coupon->min_purchase > 0 && $subtotal < (float)$coupon->min_purchase) {
            return [
                'valid' => false,
                'discount' => 0.0,
                'coupon' => null,
                'error' => get_string('coupon_minpurchase', 'local_payid', catalog_manager::format_idr((float)$coupon->min_purchase)),
            ];
        }

        if ($coupon->discount_type === 'percent') {
            $discount = round($eligibleamount * ((float)$coupon->discount_value / 100.0), 2);
            if ((float)$coupon->max_discount > 0) {
                $discount = min($discount, (float)$coupon->max_discount);
            }
        } else {
            $discount = min($eligibleamount, (float)$coupon->discount_value);
        }

        return [
            'valid' => true,
            'discount' => max(0.0, $discount),
            'coupon' => $coupon,
            'error' => null,
        ];
    }

    /**
     * Increment coupon usage count safely.
     *
     * @param int $couponid
     */
    public static function mark_used(int $couponid): void {
        global $DB;
        if ($couponid <= 0) {
            return;
        }
        $DB->execute(
            "UPDATE {local_payid_coupons} SET used_count = used_count + 1, timemodified = :now WHERE id = :id",
            ['now' => time(), 'id' => $couponid]
        );
    }
}
