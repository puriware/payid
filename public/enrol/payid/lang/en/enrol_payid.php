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
 * English language strings for enrol_payid.
 *
 * @package    enrol_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'PayID Commerce Enrolment';
$string['pluginname_desc'] = 'Manages timed course and bundle enrolments triggered by PayID Commerce purchases and vouchers, with stacking renewals and automatic suspend on expiry.';
$string['expiredaction'] = 'Enrolment expiration action';
$string['expiredaction_help'] = 'Select action to carry out when a paid or voucher enrolment expires. Default is Suspend so grades and progress are preserved for renewal.';
$string['defaultrole'] = 'Default role assignment';
$string['defaultrole_desc'] = 'Select the default role assigned to users enrolled via PayID Commerce.';
$string['enrolperiod'] = 'Default enrolment duration';
$string['enrolperiod_desc'] = 'Default length of time that enrolment is valid when not overridden by a product or voucher. 0 means unlimited.';
$string['status'] = 'Enable PayID enrolments';
$string['processexpirationstask'] = 'Process expired PayID enrolments';
$string['payid:config'] = 'Configure PayID enrolment instances';
$string['payid:manage'] = 'Manage enrolled users';
$string['payid:unenrol'] = 'Unenrol users from the course';
$string['payid:unenrolself'] = 'Unenrol self from the course';
$string['havevoucher'] = 'Have an enrolment voucher?';
$string['vouchercodeplaceholder'] = 'Enter voucher code (e.g. VCH-XXXX)';
$string['redeemvoucher'] = 'Redeem & Enrol';
$string['visitcatalog'] = 'This course is available through the PayID Course Catalog.';
$string['browsecatalog'] = 'Browse Course Catalog';
$string['privacy:metadata'] = 'The PayID enrolment plugin does not store any personal data beyond Moodle core enrolments.';
