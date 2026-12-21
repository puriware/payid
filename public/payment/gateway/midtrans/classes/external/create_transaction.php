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
 * External API to initiate Midtrans Snap transaction.
 *
 * @package    paygw_midtrans
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace paygw_midtrans\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use paygw_midtrans\helper;

defined('MOODLE_INTERNAL') || die();

/**
 * External function paygw_midtrans_create_transaction.
 */
class create_transaction extends external_api {

    /**
     * Parameters definition.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'component' => new external_value(PARAM_COMPONENT, 'Component name'),
            'paymentarea' => new external_value(PARAM_AREA, 'Payment area'),
            'itemid' => new external_value(PARAM_INT, 'Item ID'),
            'description' => new external_value(PARAM_TEXT, 'Payment description'),
        ]);
    }

    /**
     * Execute transaction creation.
     *
     * @param string $component
     * @param string $paymentarea
     * @param int $itemid
     * @param string $description
     * @return array
     */
    public static function execute(string $component, string $paymentarea, int $itemid, string $description): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
            'description' => $description,
        ]);
        self::validate_context(\context_system::instance());
        if ($params['component'] === 'local_payid' && class_exists('\local_payid\order_manager')) {
            \local_payid\order_manager::assert_payable_for_user((int)$params['itemid'], (int)$USER->id);
        }
        return helper::create_snap_transaction(
            $params['component'],
            $params['paymentarea'],
            $params['itemid'],
            $params['description'],
            $USER
        );
    }

    /**
     * Return structure definition.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'snaptoken' => new external_value(PARAM_TEXT, 'Midtrans Snap token'),
            'redirecturl' => new external_value(PARAM_URL, 'Midtrans Snap redirect URL'),
            'snapjsurl' => new external_value(PARAM_URL, 'Midtrans Snap JS URL'),
            'clientkey' => new external_value(PARAM_TEXT, 'Midtrans Client Key'),
            'snapmode' => new external_value(PARAM_ALPHA, 'Snap checkout mode (popup or redirect)'),
            'orderid' => new external_value(PARAM_TEXT, 'Midtrans Order ID'),
        ]);
    }
}
