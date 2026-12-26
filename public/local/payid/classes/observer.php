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
 * Event observers for local_payid (auto-enrol subscribers into newly published courses).
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid;

defined('MOODLE_INTERNAL') || die();

/**
 * Moodle event observer callbacks for local_payid.
 */
class observer {
    /**
     * Auto-enrol active subscribers when a new course is created in a plan's scope.
     *
     * @param \core\event\course_created $event
     */
    public static function course_created(\core\event\course_created $event): void {
        global $DB;
        if (!$DB->get_manager()->table_exists('local_payid_plans')) {
            return;
        }
        subscription_manager::sync_new_course_to_subscribers((int)$event->objectid);
    }

    /**
     * Auto-enrol active subscribers when a course becomes visible or moves into a plan's category.
     *
     * @param \core\event\course_updated $event
     */
    public static function course_updated(\core\event\course_updated $event): void {
        global $DB;
        if (!$DB->get_manager()->table_exists('local_payid_plans')) {
            return;
        }
        subscription_manager::sync_new_course_to_subscribers((int)$event->objectid);
    }
}
