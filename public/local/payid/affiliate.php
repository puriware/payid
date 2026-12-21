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
 * Affiliate Partner Portal Page (referral link & commission history).
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_payid\catalog_manager;

require_login();
if (isguestuser()) {
    redirect(new moodle_url(get_login_url()));
}

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/affiliate.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('affiliateportal', 'local_payid'));
$PAGE->set_heading(get_string('affiliateportal', 'local_payid'));

echo $OUTPUT->header();

$aff = $DB->get_record('local_payid_affiliates', ['userid' => $USER->id, 'enabled' => 1]);
if (!$aff) {
    echo $OUTPUT->notification(get_string('notanaffiliate', 'local_payid'), 'info');
    echo $OUTPUT->footer();
    exit;
}

$refurl = (new moodle_url('/local/payid/index.php', ['ref' => $aff->code]))->out(false);
$pending = (float)$DB->get_field_sql("SELECT COALESCE(SUM(commission_amount), 0) FROM {local_payid_commissions} WHERE affiliate_id = :aid AND status = 'pending'", ['aid' => $aff->id]);
$paid = (float)$DB->get_field_sql("SELECT COALESCE(SUM(commission_amount), 0) FROM {local_payid_commissions} WHERE affiliate_id = :aid AND status = 'paid'", ['aid' => $aff->id]);

echo html_writer::start_div('card mb-4 shadow-sm');
echo html_writer::start_div('card-body');
echo html_writer::tag('h5', get_string('yourreferrallink', 'local_payid'), ['class' => 'card-title']);
echo html_writer::div(
    '<input type="text" class="form-control form-control-sm d-inline-block" style="max-width:460px;" readonly value="' . s($refurl) . '">' .
    ' <button type="button" class="btn btn-primary btn-sm" onclick="navigator.clipboard.writeText(' . json_encode($refurl) . '); this.textContent=' . json_encode(get_string('copied', 'local_payid')) . ';">' . get_string('copycode', 'local_payid') . '</button>',
    'mb-3'
);
echo html_writer::div(
    get_string('commissionrate', 'local_payid') . ': <strong>' . rtrim(rtrim(number_format((float)$aff->commission_rate, 2), '0'), '.') . '%</strong> &bull; ' .
    get_string('pendingcommission', 'local_payid') . ': <strong class="text-warning">' . catalog_manager::format_idr($pending) . '</strong> &bull; ' .
    get_string('paidcommission', 'local_payid') . ': <strong class="text-success">' . catalog_manager::format_idr($paid) . '</strong>'
);
echo html_writer::end_div();
echo html_writer::end_div();

$comms = $DB->get_records('local_payid_commissions', ['affiliate_id' => $aff->id], 'timecreated DESC');
if (empty($comms)) {
    echo $OUTPUT->notification(get_string('nocommissions', 'local_payid'), 'info');
} else {
    $table = new html_table();
    $table->attributes['class'] = 'table table-striped table-sm';
    $table->head = [get_string('date'), get_string('subtotal', 'local_payid'), get_string('commissionamount', 'local_payid'), get_string('status')];
    foreach ($comms as $c) {
        $table->data[] = [
            userdate($c->timecreated),
            catalog_manager::format_idr((float)$c->order_amount),
            '<strong>' . catalog_manager::format_idr((float)$c->commission_amount) . '</strong>',
            s(strtoupper($c->status)),
        ];
    }
    echo html_writer::table($table);
}

echo $OUTPUT->footer();
