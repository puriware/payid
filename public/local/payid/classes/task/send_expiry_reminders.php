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
 * Scheduled task to remind students before their paid course access expires.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid\task;

use local_payid\notifier;

/**
 * Sends H-7, H-3, H-1 expiry reminders for enrol_payid enrolments.
 */
class send_expiry_reminders extends \core\task\scheduled_task {
    /**
     * Task name.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task_expiry_reminders', 'local_payid');
    }

    /**
     * Execute task.
     */
    public function execute(): void {
        global $DB;

        $daysstr = (string)get_config('local_payid', 'reminderdays');
        if ($daysstr === '') {
            $daysstr = '7,3,1';
        }
        $dayslist = array_filter(array_map('intval', explode(',', $daysstr)), fn($d) => $d > 0);
        if (empty($dayslist)) {
            return;
        }

        $now = time();
        foreach ($dayslist as $days) {
            $windowstart = $now + (($days - 1) * DAYSECS);
            $windowend = $now + ($days * DAYSECS);

            $sql = "SELECT ue.id, ue.userid, ue.timeend, c.id AS courseid, c.fullname
                      FROM {user_enrolments} ue
                      JOIN {enrol} e ON e.id = ue.enrolid
                      JOIN {course} c ON c.id = e.courseid
                     WHERE e.enrol = 'payid'
                       AND ue.status = :active
                       AND ue.timeend > :wstart
                       AND ue.timeend <= :wend";
            $records = $DB->get_records_sql($sql, [
                'active' => ENROL_USER_ACTIVE,
                'wstart' => $windowstart,
                'wend' => $windowend,
            ]);

            foreach ($records as $rec) {
                $course = (object)['id' => $rec->courseid, 'fullname' => $rec->fullname];
                notifier::send_expiry_reminder((int)$rec->userid, $course, $days, (int)$rec->timeend);
            }
        }
    }
}
