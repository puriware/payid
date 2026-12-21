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

    return true;
}
