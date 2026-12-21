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
 * Scheduled task to reconcile waiting_payment orders across all 5 Indonesian gateways.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid\task;

use local_payid\order_manager;

/**
 * Polls gateway status APIs for recent waiting_payment orders in case webhooks were delayed/missed.
 */
class reconcile_waiting_orders extends \core\task\scheduled_task {

    /**
     * Task name.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task_reconcile_orders', 'local_payid');
    }

    /**
     * Execute reconciliation for up to 50 waiting_payment orders from the last 48 hours.
     */
    public function execute(): void {
        global $DB;

        $cutoff = time() - (48 * HOURSECS);
        $orders = $DB->get_records_select(
            'local_payid_orders',
            "status = 'waiting_payment' AND timecreated >= :cutoff",
            ['cutoff' => $cutoff],
            'timemodified ASC',
            'id',
            0,
            50
        );

        foreach ($orders as $order) {
            order_manager::sync_order_payment_status((int)$order->id);
        }
    }
}
