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
 * Moodle 5.3 Hook API callbacks for local_payid.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid;

use core\hook\navigation\primary_extend;

/**
 * Adds Course Catalog link directly into Boost Primary Navigation bar.
 */
class hook_callbacks {

    /**
     * Extend primary navigation with PayID Course Catalog.
     *
     * @param primary_extend $hook
     */
    public static function extend_primary_navigation(primary_extend $hook): void {
        global $USER;

        $primaryview = $hook->get_primaryview();
        $label = get_string('catalog', 'local_payid');
        if (isloggedin() && !isguestuser()) {
            $count = cart_manager::get_cart_count((int)$USER->id);
            if ($count > 0) {
                $label .= " ({$count})";
            }
        }
        $primaryview->add(
            $label,
            new \moodle_url('/local/payid/index.php'),
            \navigation_node::TYPE_CUSTOM,
            null,
            'local_payid_primary_catalog'
        );
    }
}
