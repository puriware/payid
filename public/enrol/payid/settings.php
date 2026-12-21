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
 * Settings for enrol_payid.
 *
 * @package    enrol_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_heading(
        'enrol_payid_settings',
        '',
        get_string('pluginname_desc', 'enrol_payid')
    ));

    // Default expiry action: Suspend user (keeping grades & progress for renewal).
    $options = [
        ENROL_EXT_REMOVED_SUSPEND        => get_string('extremovedsuspend', 'enrol'),
        ENROL_EXT_REMOVED_SUSPENDNOROLES => get_string('extremovedsuspendnoroles', 'enrol'),
        ENROL_EXT_REMOVED_KEEP           => get_string('extremovedkeep', 'enrol'),
        ENROL_EXT_REMOVED_UNENROL        => get_string('extremovedunenrol', 'enrol'),
    ];
    $settings->add(new admin_setting_configselect(
        'enrol_payid/expiredaction',
        get_string('expiredaction', 'enrol_payid'),
        get_string('expiredaction_help', 'enrol_payid'),
        ENROL_EXT_REMOVED_SUSPEND,
        $options
    ));

    if (!during_initial_install()) {
        $roleoptions = get_default_enrol_roles(context_system::instance());
        $student = get_archetype_roles('student');
        $student = reset($student);
        $settings->add(new admin_setting_configselect(
            'enrol_payid/roleid',
            get_string('defaultrole', 'enrol_payid'),
            get_string('defaultrole_desc', 'enrol_payid'),
            $student->id ?? null,
            $roleoptions
        ));
    }

    $settings->add(new admin_setting_configduration(
        'enrol_payid/enrolperiod',
        get_string('enrolperiod', 'enrol_payid'),
        get_string('enrolperiod_desc', 'enrol_payid'),
        0
    ));
}
