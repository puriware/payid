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
 * Payment subsystem callback implementation for local_payid.
 *
 * @package    local_payid
 * @category   payment
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid\payment;

use core_payment\local\entities\payable;
use local_payid\order_manager;

/**
 * Connects local_payid orders to Moodle core_payment subsystem.
 */
class service_provider implements \core_payment\local\callback\service_provider {

    /**
     * Returns the payable amount, currency, and accountid for an order.
     *
     * @param string $paymentarea
     * @param int $itemid Order ID
     * @return payable
     */
    public static function get_payable(string $paymentarea, int $itemid): payable {
        global $DB, $USER;
        $order = $DB->get_record('local_payid_orders', ['id' => $itemid], '*', MUST_EXIST);

        // Enforce ownership when invoked in an authenticated browser/AJAX request (not server webhooks).
        if (!defined('NO_MOODLE_COOKIES') && !empty($USER->id)) {
            $context = \context_system::instance();
            if ((int)$order->userid !== (int)$USER->id && !has_capability('local/payid:manageorders', $context)) {
                throw new \moodle_exception('ordernotfound', 'local_payid');
            }
        }

        return new payable((float)$order->total_amount, (string)$order->currency, (int)$order->accountid);
    }

    /**
     * Returns the redirect URL after successful payment.
     *
     * @param string $paymentarea
     * @param int $itemid Order ID
     * @return \moodle_url
     */
    public static function get_success_url(string $paymentarea, int $itemid): \moodle_url {
        return new \moodle_url('/local/payid/invoice.php', ['id' => $itemid, 'paid' => 1]);
    }

    /**
     * Delivers the purchased courses/packages to the user.
     *
     * @param string $paymentarea
     * @param int $itemid Order ID
     * @param int $paymentid
     * @param int $userid
     * @return bool
     */
    public static function deliver_order(string $paymentarea, int $itemid, int $paymentid, int $userid): bool {
        return order_manager::deliver_order($itemid, $paymentid, $userid);
    }
}
