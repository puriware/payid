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
 * Scheduled task to expire unpaid pending orders.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid\task;

/**
 * Marks overdue pending / waiting_payment orders as expired.
 */
class expire_pending_orders extends \core\task\scheduled_task {
    /**
     * Task name.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task_expire_orders', 'local_payid');
    }

    /**
     * Execute task.
     */
    public function execute(): void {
        global $DB;
        $now = time();
        $DB->execute(
            "UPDATE {local_payid_orders}
                SET status = 'expired', timemodified = :now1
              WHERE status IN ('pending', 'waiting_payment')
                AND timeexpired > 0
                AND timeexpired < :now2",
            ['now1' => $now, 'now2' => $now]
        );
    }
}
