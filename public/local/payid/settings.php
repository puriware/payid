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
 * Admin settings and navigation tree for local_payid.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig ||
    has_capability('local/payid:manageproducts', context_system::instance()) ||
    has_capability('local/payid:managevouchers', context_system::instance()) ||
    has_capability('local/payid:viewreports', context_system::instance())) {

    $ADMIN->add('localplugins', new admin_category('local_payid_cat', get_string('pluginname', 'local_payid')));

    // General settings.
    $settings = new admin_settingpage('local_payid_settings', get_string('generalsettings', 'local_payid'));
    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_configtext(
            'local_payid/invoiceprefix',
            get_string('invoiceprefix', 'local_payid'),
            get_string('invoiceprefix_desc', 'local_payid'),
            'INV',
            PARAM_ALPHANUMEXT
        ));
        $settings->add(new admin_setting_configtext(
            'local_payid/orderexpiryhours',
            get_string('orderexpiryhours', 'local_payid'),
            get_string('orderexpiryhours_desc', 'local_payid'),
            24,
            PARAM_INT
        ));
        $settings->add(new admin_setting_configtext(
            'local_payid/reminderdays',
            get_string('reminderdays', 'local_payid'),
            get_string('reminderdays_desc', 'local_payid'),
            '7,3,1',
            PARAM_TEXT
        ));
        $settings->add(new admin_setting_configtext(
            'local_payid/renewalwindowdays',
            get_string('renewalwindowdays', 'local_payid'),
            get_string('renewalwindowdays_desc', 'local_payid'),
            7,
            PARAM_INT
        ));
        $settings->add(new admin_setting_configtext(
            'local_payid/companyname',
            get_string('companyname', 'local_payid'),
            get_string('companyname_desc', 'local_payid'),
            '',
            PARAM_TEXT
        ));
        $settings->add(new admin_setting_configtextarea(
            'local_payid/companyaddress',
            get_string('companyaddress', 'local_payid'),
            get_string('companyaddress_desc', 'local_payid'),
            '',
            PARAM_TEXT
        ));
        $settings->add(new admin_setting_configtext(
            'local_payid/companyemail',
            get_string('companyemail', 'local_payid'),
            get_string('companyemail_desc', 'local_payid'),
            '',
            PARAM_TEXT
        ));
        $settings->add(new admin_setting_configtext(
            'local_payid/companyphone',
            get_string('companyphone', 'local_payid'),
            get_string('companyphone_desc', 'local_payid'),
            '',
            PARAM_TEXT
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_payid/tax_enabled',
            get_string('tax_enabled', 'local_payid'),
            get_string('tax_enabled_desc', 'local_payid'),
            0
        ));
        $settings->add(new admin_setting_configtext(
            'local_payid/tax_label',
            get_string('tax_label', 'local_payid'),
            get_string('tax_label_desc', 'local_payid'),
            'PPN',
            PARAM_TEXT
        ));
        $settings->add(new admin_setting_configtext(
            'local_payid/tax_rate',
            get_string('tax_rate', 'local_payid'),
            get_string('tax_rate_desc', 'local_payid'),
            '11',
            PARAM_FLOAT
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_payid/tax_inclusive',
            get_string('tax_inclusive', 'local_payid'),
            get_string('tax_inclusive_desc', 'local_payid'),
            0
        ));
        $settings->add(new admin_setting_configtext(
            'local_payid/affiliate_default_rate',
            get_string('affiliate_default_rate', 'local_payid'),
            get_string('affiliate_default_rate_desc', 'local_payid'),
            '10',
            PARAM_FLOAT
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_payid/attach_pdf_invoice',
            get_string('attach_pdf_invoice', 'local_payid'),
            get_string('attach_pdf_invoice_desc', 'local_payid'),
            1
        ));

        // Subscription & Membership Settings (v2.3.0).
        $settings->add(new admin_setting_heading(
            'local_payid/sub_heading',
            get_string('sub_settings_heading', 'local_payid'),
            get_string('sub_settings_heading_desc', 'local_payid')
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_payid/sub_enable_trial',
            get_string('sub_enable_trial', 'local_payid'),
            get_string('sub_enable_trial_desc', 'local_payid'),
            0
        ));
        $settings->add(new admin_setting_configselect(
            'local_payid/sub_switch_policy',
            get_string('sub_switch_policy', 'local_payid'),
            get_string('sub_switch_policy_desc', 'local_payid'),
            'stack',
            [
                'stack' => get_string('sub_switch_stack', 'local_payid'),
                'prorate' => get_string('sub_switch_prorate', 'local_payid'),
                'immediate' => get_string('sub_switch_immediate', 'local_payid'),
            ]
        ));
        $settings->add(new admin_setting_configtext(
            'local_payid/sub_renewal_days_before',
            get_string('sub_renewal_days_before', 'local_payid'),
            get_string('sub_renewal_days_before_desc', 'local_payid'),
            '5',
            PARAM_INT
        ));
        $settings->add(new admin_setting_configtext(
            'local_payid/sub_default_grace_days',
            get_string('sub_default_grace_days', 'local_payid'),
            get_string('sub_default_grace_days_desc', 'local_payid'),
            '3',
            PARAM_INT
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_payid/sub_enable_autodebit',
            get_string('sub_enable_autodebit', 'local_payid'),
            get_string('sub_enable_autodebit_desc', 'local_payid'),
            0
        ));
    }
    $ADMIN->add('local_payid_cat', $settings);

    // Admin management pages.
    $ADMIN->add('local_payid_cat', new admin_externalpage(
        'local_payid_dashboard',
        get_string('dashboard', 'local_payid'),
        new moodle_url('/local/payid/manage/dashboard.php'),
        'local/payid:viewreports'
    ));
    $ADMIN->add('local_payid_cat', new admin_externalpage(
        'local_payid_products',
        get_string('manageproducts', 'local_payid'),
        new moodle_url('/local/payid/manage/products.php'),
        'local/payid:manageproducts'
    ));
    $ADMIN->add('local_payid_cat', new admin_externalpage(
        'local_payid_coupons',
        get_string('managecoupons', 'local_payid'),
        new moodle_url('/local/payid/manage/coupons.php'),
        'local/payid:managecoupons'
    ));
    $ADMIN->add('local_payid_cat', new admin_externalpage(
        'local_payid_vouchers',
        get_string('managevouchers', 'local_payid'),
        new moodle_url('/local/payid/manage/vouchers.php'),
        'local/payid:managevouchers'
    ));
    $ADMIN->add('local_payid_cat', new admin_externalpage(
        'local_payid_orders',
        get_string('manageorders', 'local_payid'),
        new moodle_url('/local/payid/manage/orders.php'),
        'local/payid:viewreports'
    ));
    $ADMIN->add('local_payid_cat', new admin_externalpage(
        'local_payid_affiliates',
        get_string('manageaffiliates', 'local_payid'),
        new moodle_url('/local/payid/manage/affiliates.php'),
        'local/payid:manageorders'
    ));
    $ADMIN->add('local_payid_cat', new admin_externalpage(
        'local_payid_plans',
        get_string('admin_plans', 'local_payid'),
        new moodle_url('/local/payid/admin_plans.php'),
        'local/payid:manageproducts'
    ));
    $ADMIN->add('local_payid_cat', new admin_externalpage(
        'local_payid_subscriptions',
        get_string('admin_subscriptions', 'local_payid'),
        new moodle_url('/local/payid/admin_subscriptions.php'),
        'local/payid:manageorders'
    ));
}
