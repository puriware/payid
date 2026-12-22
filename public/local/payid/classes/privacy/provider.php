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
 * Privacy Subsystem implementation for local_payid.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;

/**
 * Privacy provider for local_payid.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {

    /**
     * Describe personal data stored by local_payid.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_payid_cart', [
            'userid' => 'privacy:metadata:userid',
            'productid' => 'privacy:metadata:productid',
            'timecreated' => 'privacy:metadata:timecreated',
        ], 'privacy:metadata:local_payid_cart');

        $collection->add_database_table('local_payid_orders', [
            'userid' => 'privacy:metadata:userid',
            'order_number' => 'privacy:metadata:order_number',
            'total_amount' => 'privacy:metadata:total_amount',
            'buyer_company' => 'privacy:metadata:buyer_company',
            'buyer_npwp' => 'privacy:metadata:buyer_npwp',
            'status' => 'privacy:metadata:status',
            'timecreated' => 'privacy:metadata:timecreated',
        ], 'privacy:metadata:local_payid_orders');

        $collection->add_database_table('local_payid_affiliates', [
            'userid' => 'privacy:metadata:userid',
            'code' => 'privacy:metadata:referral_code',
            'bank_info' => 'privacy:metadata:bank_info',
            'timecreated' => 'privacy:metadata:timecreated',
        ], 'privacy:metadata:local_payid_affiliates');

        $collection->add_database_table('local_payid_commissions', [
            'affiliate_id' => 'privacy:metadata:affiliate_id',
            'orderid' => 'privacy:metadata:orderid',
            'commission_amount' => 'privacy:metadata:commission_amount',
            'status' => 'privacy:metadata:status',
            'timecreated' => 'privacy:metadata:timecreated',
        ], 'privacy:metadata:local_payid_commissions');

        $collection->add_database_table('local_payid_voucher_uses', [
            'userid' => 'privacy:metadata:userid',
            'voucherid' => 'privacy:metadata:voucherid',
            'timecreated' => 'privacy:metadata:timecreated',
        ], 'privacy:metadata:local_payid_voucher_uses');

        $collection->add_database_table('local_payid_enrol_logs', [
            'userid' => 'privacy:metadata:userid',
            'courseid' => 'privacy:metadata:courseid',
            'action' => 'privacy:metadata:action',
            'timecreated' => 'privacy:metadata:timecreated',
        ], 'privacy:metadata:local_payid_enrol_logs');

        $collection->add_database_table('local_payid_subscriptions', [
            'userid' => 'privacy:metadata:userid',
            'planid' => 'privacy:metadata:planid',
            'status' => 'privacy:metadata:status',
            'gateway' => 'privacy:metadata:gateway',
            'current_period_start' => 'privacy:metadata:current_period_start',
            'current_period_end' => 'privacy:metadata:current_period_end',
            'timecreated' => 'privacy:metadata:timecreated',
        ], 'privacy:metadata:local_payid_subscriptions');

        $collection->add_database_table('local_payid_sub_events', [
            'userid' => 'privacy:metadata:userid',
            'subscriptionid' => 'privacy:metadata:subscriptionid',
            'event_type' => 'privacy:metadata:event_type',
            'timecreated' => 'privacy:metadata:timecreated',
        ], 'privacy:metadata:local_payid_sub_events');

        return $collection;
    }

    /**
     * Get contexts containing user data.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $contextlist->add_system_context();
        return $contextlist;
    }

    /**
     * Export user data.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        $context = \context_system::instance();

        $orders = $DB->get_records('local_payid_orders', ['userid' => $userid]);
        if ($orders) {
            \core_privacy\local\request\writer::with_context($context)
                ->export_data([get_string('pluginname', 'local_payid'), 'orders'], (object)['orders' => array_values($orders)]);
        }
        $vouchers = $DB->get_records('local_payid_voucher_uses', ['userid' => $userid]);
        if ($vouchers) {
            \core_privacy\local\request\writer::with_context($context)
                ->export_data([get_string('pluginname', 'local_payid'), 'vouchers'], (object)['vouchers' => array_values($vouchers)]);
        }
        $affiliate = $DB->get_record('local_payid_affiliates', ['userid' => $userid]);
        if ($affiliate) {
            $commissions = $DB->get_records('local_payid_commissions', ['affiliate_id' => $affiliate->id]);
            \core_privacy\local\request\writer::with_context($context)
                ->export_data([get_string('pluginname', 'local_payid'), 'affiliate'], (object)[
                    'profile' => $affiliate,
                    'commissions' => array_values($commissions),
                ]);
        }
        $subscriptions = $DB->get_records('local_payid_subscriptions', ['userid' => $userid]);
        if ($subscriptions) {
            $subevents = $DB->get_records('local_payid_sub_events', ['userid' => $userid]);
            \core_privacy\local\request\writer::with_context($context)
                ->export_data([get_string('pluginname', 'local_payid'), 'subscriptions'], (object)[
                    'subscriptions' => array_values($subscriptions),
                    'events' => array_values($subevents),
                ]);
        }
    }

    /**
     * Delete all data in context (noop for financial records except cart).
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context->contextlevel === CONTEXT_SYSTEM) {
            $DB->delete_records('local_payid_cart');
        }
    }

    /**
     * Delete user cart data.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        $DB->delete_records('local_payid_cart', ['userid' => $contextlist->get_user()->id]);
    }

    /**
     * Get users in context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist): void {
        if ($userlist->get_context()->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT DISTINCT userid FROM {local_payid_orders}', []);
        $userlist->add_from_sql('userid', 'SELECT DISTINCT userid FROM {local_payid_voucher_uses}', []);
        $userlist->add_from_sql('userid', 'SELECT DISTINCT userid FROM {local_payid_affiliates}', []);
    }

    /**
     * Delete data for users.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        $userids = $userlist->get_userids();
        if (!empty($userids)) {
            [$insql, $params] = $DB->get_in_or_equal($userids);
            $DB->delete_records_select('local_payid_cart', "userid {$insql}", $params);
        }
    }
}
