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
 * Upgrade steps for local_payid (v2.0.0 schema additions).
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Execute local_payid database upgrades.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_payid_upgrade(int $oldversion): bool {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026122201) {
        // 1. Add tax, B2B NPWP, corporate seat, and affiliate columns to local_payid_orders.
        $table = new xmldb_table('local_payid_orders');
        $fields = [
            new xmldb_field('tax_rate', XMLDB_TYPE_NUMBER, '5, 2', null, XMLDB_NOTNULL, null, '0', 'discount_amount'),
            new xmldb_field('tax_amount', XMLDB_TYPE_NUMBER, '12, 2', null, XMLDB_NOTNULL, null, '0', 'tax_rate'),
            new xmldb_field('order_type', XMLDB_TYPE_CHAR, '24', null, XMLDB_NOTNULL, null, 'personal', 'couponid'),
            new xmldb_field('seat_batch_id', XMLDB_TYPE_CHAR, '64', null, null, null, null, 'order_type'),
            new xmldb_field('buyer_company', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'seat_batch_id'),
            new xmldb_field('buyer_npwp', XMLDB_TYPE_CHAR, '32', null, null, null, null, 'buyer_company'),
            new xmldb_field('affiliate_id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'buyer_npwp'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        // 2. Create local_payid_affiliates table.
        $afftable = new xmldb_table('local_payid_affiliates');
        if (!$dbman->table_exists($afftable)) {
            $afftable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $afftable->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $afftable->add_field('code', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
            $afftable->add_field('commission_rate', XMLDB_TYPE_NUMBER, '5, 2', null, XMLDB_NOTNULL, null, '10');
            $afftable->add_field('bank_info', XMLDB_TYPE_CHAR, '255', null, null, null, null);
            $afftable->add_field('enabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
            $afftable->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $afftable->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $afftable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $afftable->add_key('code_uq', XMLDB_KEY_UNIQUE, ['code']);
            $afftable->add_key('userid_fk', XMLDB_KEY_FOREIGN_UNIQUE, ['userid'], 'user', ['id']);
            $dbman->create_table($afftable);
        }

        // 3. Create local_payid_commissions table.
        $comtable = new xmldb_table('local_payid_commissions');
        if (!$dbman->table_exists($comtable)) {
            $comtable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $comtable->add_field('affiliate_id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $comtable->add_field('orderid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $comtable->add_field('order_amount', XMLDB_TYPE_NUMBER, '12, 2', null, XMLDB_NOTNULL, null, '0');
            $comtable->add_field('commission_amount', XMLDB_TYPE_NUMBER, '12, 2', null, XMLDB_NOTNULL, null, '0');
            $comtable->add_field('status', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, 'pending');
            $comtable->add_field('timepaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $comtable->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $comtable->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $comtable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $comtable->add_key('affiliate_fk', XMLDB_KEY_FOREIGN, ['affiliate_id'], 'local_payid_affiliates', ['id']);
            $comtable->add_key('order_fk', XMLDB_KEY_FOREIGN_UNIQUE, ['orderid'], 'local_payid_orders', ['id']);
            $comtable->add_index('status_idx', XMLDB_INDEX_NOTUNIQUE, ['status']);
            $dbman->create_table($comtable);
        }

        upgrade_plugin_savepoint(true, 2026122201, 'local', 'payid');
    }

    if ($oldversion < 2026122300) {
        // 1. Create local_payid_plans table.
        $plantable = new xmldb_table('local_payid_plans');
        if (!$dbman->table_exists($plantable)) {
            $plantable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $plantable->add_field('code', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
            $plantable->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
            $plantable->add_field('description', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $plantable->add_field('descriptionformat', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '1');
            $plantable->add_field('scope_type', XMLDB_TYPE_CHAR, '24', null, XMLDB_NOTNULL, null, 'all_courses');
            $plantable->add_field('scope_ids', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $plantable->add_field('auto_enroll_new', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
            $plantable->add_field('price', XMLDB_TYPE_NUMBER, '12, 2', null, XMLDB_NOTNULL, null, '0');
            $plantable->add_field('compare_price', XMLDB_TYPE_NUMBER, '12, 2', null, null, null, null);
            $plantable->add_field('currency', XMLDB_TYPE_CHAR, '3', null, XMLDB_NOTNULL, null, 'IDR');
            $plantable->add_field('accountid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $plantable->add_field('billing_interval', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, 'month');
            $plantable->add_field('billing_interval_count', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1');
            $plantable->add_field('trial_days', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $plantable->add_field('grace_days', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '3');
            $plantable->add_field('roleid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $plantable->add_field('featured', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
            $plantable->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $plantable->add_field('status', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, 'active');
            $plantable->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $plantable->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $plantable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $plantable->add_key('code_uq', XMLDB_KEY_UNIQUE, ['code']);
            $plantable->add_index('status_idx', XMLDB_INDEX_NOTUNIQUE, ['status']);
            $dbman->create_table($plantable);
        }

        // 2. Create local_payid_subscriptions table.
        $subtable = new xmldb_table('local_payid_subscriptions');
        if (!$dbman->table_exists($subtable)) {
            $subtable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $subtable->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $subtable->add_field('planid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $subtable->add_field('status', XMLDB_TYPE_CHAR, '24', null, XMLDB_NOTNULL, null, 'active');
            $subtable->add_field('billing_mode', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, 'managed');
            $subtable->add_field('gateway', XMLDB_TYPE_CHAR, '32', null, null, null, null);
            $subtable->add_field('gateway_sub_id', XMLDB_TYPE_CHAR, '128', null, null, null, null);
            $subtable->add_field('gateway_customer_id', XMLDB_TYPE_CHAR, '128', null, null, null, null);
            $subtable->add_field('current_period_start', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $subtable->add_field('current_period_end', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $subtable->add_field('grace_end', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $subtable->add_field('cancel_at_period_end', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
            $subtable->add_field('timecancelled', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $subtable->add_field('last_orderid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $subtable->add_field('pending_renewal_orderid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $subtable->add_field('renewal_count', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $subtable->add_field('auto_invoice', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
            $subtable->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $subtable->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $subtable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $subtable->add_key('userid_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $subtable->add_key('planid_fk', XMLDB_KEY_FOREIGN, ['planid'], 'local_payid_plans', ['id']);
            $subtable->add_index('user_status_idx', XMLDB_INDEX_NOTUNIQUE, ['userid', 'status']);
            $subtable->add_index('status_period_idx', XMLDB_INDEX_NOTUNIQUE, ['status', 'current_period_end']);
            $subtable->add_index('gw_sub_idx', XMLDB_INDEX_NOTUNIQUE, ['gateway_sub_id']);
            $dbman->create_table($subtable);
        }

        // 3. Create local_payid_sub_events table.
        $evtable = new xmldb_table('local_payid_sub_events');
        if (!$dbman->table_exists($evtable)) {
            $evtable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $evtable->add_field('subscriptionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $evtable->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $evtable->add_field('event_type', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null);
            $evtable->add_field('details', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $evtable->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $evtable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $evtable->add_key('subid_fk', XMLDB_KEY_FOREIGN, ['subscriptionid'], 'local_payid_subscriptions', ['id']);
            $evtable->add_index('sub_event_idx', XMLDB_INDEX_NOTUNIQUE, ['subscriptionid', 'event_type']);
            $dbman->create_table($evtable);
        }

        upgrade_plugin_savepoint(true, 2026122300, 'local', 'payid');
    }

    // Helper to idempotently add a column even if MySQL/Windows metacache or information_schema lags.
    $addfieldifmissing = static function (xmldb_table $table, xmldb_field $field) use ($DB, $dbman): void {
        $cols = $DB->get_columns($table->getName(), false);
        $colslower = array_change_key_case($cols, CASE_LOWER);
        if (array_key_exists(strtolower($field->getName()), $colslower) || $dbman->field_exists($table, $field)) {
            return;
        }
        try {
            $dbman->add_field($table, $field);
        } catch (\ddl_change_structure_exception $e) {
            $msg = strtolower($e->getMessage() . ' ' . ($e->debuginfo ?? ''));
            if (strpos($msg, 'duplicate column') === false && strpos($msg, 'already exists') === false) {
                throw $e;
            }
        }
    };

    if ($oldversion < 2026122600) {
        // Hybrid per-product subscription columns on local_payid_products.
        $DB->reset_caches();
        $table = new xmldb_table('local_payid_products');
        $fields = [
            new xmldb_field('purchase_mode', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, 'one_time', 'duration_unit'),
            new xmldb_field('sub_price', XMLDB_TYPE_NUMBER, '12, 2', null, XMLDB_NOTNULL, null, '0', 'purchase_mode'),
            new xmldb_field('sub_interval', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, 'month', 'sub_price'),
            new xmldb_field('sub_interval_count', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1', 'sub_interval'),
            new xmldb_field('linked_planid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'sub_interval_count'),
        ];
        foreach ($fields as $field) {
            $addfieldifmissing($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026122600, 'local', 'payid');
    }

    if ($oldversion < 2026122601) {
        // Bilingual Bahasa Indonesia description fields for products and membership plans.
        $DB->reset_caches();
        $prodtable = new xmldb_table('local_payid_products');
        $prodfield = new xmldb_field('description_id', XMLDB_TYPE_TEXT, null, null, null, null, null, 'descriptionformat');
        $addfieldifmissing($prodtable, $prodfield);

        $plantable = new xmldb_table('local_payid_plans');
        $planfield = new xmldb_field('description_id', XMLDB_TYPE_TEXT, null, null, null, null, null, 'descriptionformat');
        $addfieldifmissing($plantable, $planfield);

        upgrade_plugin_savepoint(true, 2026122601, 'local', 'payid');
    }

    return true;
}
