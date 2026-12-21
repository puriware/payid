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
 * Scheduled task to process expired PayID enrolments.
 *
 * @package    enrol_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_payid\task;

/**
 * Process expired enrolments (default: suspend user keeping grades).
 */
class process_expirations extends \core\task\scheduled_task {
    /**
     * Task name.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('processexpirationstask', 'enrol_payid');
    }

    /**
     * Execute expiration processing.
     */
    public function execute(): void {
        $enrol = enrol_get_plugin('payid');
        if ($enrol) {
            $trace = new \text_progress_trace();
            $enrol->process_expirations($trace);
        }
    }
}
