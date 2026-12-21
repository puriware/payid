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
 * Order refunded event for local_payid.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid\event;

/**
 * Fired when an order is refunded and course access suspended.
 */
class order_refunded extends \core\event\base {
    protected function init(): void {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_payid_orders';
    }

    public static function get_name(): string {
        return get_string('event_order_refunded', 'local_payid');
    }

    public function get_description(): string {
        return "PayID order #{$this->objectid} was refunded for user {$this->relateduserid}.";
    }

    public function get_url(): \moodle_url {
        return new \moodle_url('/local/payid/invoice.php', ['id' => $this->objectid]);
    }
}
