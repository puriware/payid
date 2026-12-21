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
 * Privacy Subsystem implementation for paygw_payidduitku.
 *
 * @package    paygw_payidduitku
 * @category   privacy
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace paygw_payidduitku\privacy;

use core_payment\privacy\paygw_provider;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;

/**
 * Privacy provider for paygw_payidduitku implementing core_payment paygw_provider.
 */
class provider implements \core_privacy\local\metadata\provider, paygw_provider {

    /**
     * Describe stored and externally transmitted personal data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('paygw_payidduitku', [
            'userid' => 'privacy:metadata:userid',
            'merchant_order_id' => 'privacy:metadata:orderid',
            'status' => 'privacy:metadata:status',
        ], 'privacy:metadata:paygw_payidduitku');

        $collection->add_external_location_link('duitku', [
            'fullname' => 'privacy:metadata:external:fullname',
            'email' => 'privacy:metadata:external:email',
            'phone' => 'privacy:metadata:external:phone',
        ], 'privacy:metadata:external');

        return $collection;
    }

    /**
     * Export payment data for a specific payment record.
     *
     * @param \context $context
     * @param array $subcontext
     * @param \stdClass $payment
     */
    public static function export_payment_data(\context $context, array $subcontext, \stdClass $payment): void {
        global $DB;

        $subcontext[] = get_string('gatewayname', 'paygw_payidduitku');
        $record = $DB->get_record('paygw_payidduitku', ['paymentid' => $payment->id]);
        if ($record) {
            writer::with_context($context)->export_data($subcontext, (object)[
                'merchant_order_id' => $record->merchant_order_id,
                'reference' => $record->reference,
                'status' => $record->status,
            ]);
        }
    }

    /**
     * Delete all payment records matching the given payment SQL.
     *
     * @param string $paymentsql
     * @param array $paymentparams
     */
    public static function delete_data_for_payment_sql(string $paymentsql, array $paymentparams): void {
        global $DB;
        $DB->delete_records_select('paygw_payidduitku', "paymentid IN ({$paymentsql})", $paymentparams);
    }
}
