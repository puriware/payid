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

namespace paygw_payidduitku\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use paygw_payidduitku\helper;

defined('MOODLE_INTERNAL') || die();

class create_transaction extends external_api {
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'component' => new external_value(PARAM_COMPONENT, 'Component name'),
            'paymentarea' => new external_value(PARAM_AREA, 'Payment area'),
            'itemid' => new external_value(PARAM_INT, 'Item ID'),
            'description' => new external_value(PARAM_TEXT, 'Payment description'),
        ]);
    }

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
        return helper::create_invoice($params['component'], $params['paymentarea'], $params['itemid'], $params['description'], $USER);
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'redirecturl' => new external_value(PARAM_URL, 'Duitku Payment URL'),
            'orderid' => new external_value(PARAM_TEXT, 'Duitku Merchant Order ID'),
        ]);
    }
}
