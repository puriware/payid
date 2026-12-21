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
 * Admin Affiliate Partners & Commission Payout Management.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use local_payid\catalog_manager;

require_login();
$context = context_system::instance();
require_capability('local/payid:manageorders', $context);

$action = optional_param('action', '', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);

if ($action === 'addpartner' && confirm_sesskey()) {
    $email = required_param('email', PARAM_EMAIL);
    $code = strtoupper(trim(required_param('code', PARAM_ALPHANUMEXT)));
    $rate = max(0, min(100, optional_param('rate', 10.0, PARAM_FLOAT)));
    $bank = optional_param('bank_info', '', PARAM_TEXT);

    $user = $DB->get_record('user', ['email' => $email, 'deleted' => 0]);
    if (!$user) {
        redirect(new moodle_url('/local/payid/manage/affiliates.php'), get_string('affiliate_usernotfound', 'local_payid'), null, \core\output\notification::NOTIFY_ERROR);
    }
    if ($DB->record_exists('local_payid_affiliates', ['code' => $code]) || $DB->record_exists('local_payid_affiliates', ['userid' => $user->id])) {
        redirect(new moodle_url('/local/payid/manage/affiliates.php'), get_string('affiliate_exists', 'local_payid'), null, \core\output\notification::NOTIFY_ERROR);
    }
    $now = time();
    $DB->insert_record('local_payid_affiliates', (object)[
        'userid' => $user->id,
        'code' => $code,
        'commission_rate' => $rate,
        'bank_info' => $bank,
        'enabled' => 1,
        'timecreated' => $now,
        'timemodified' => $now,
    ]);
    redirect(new moodle_url('/local/payid/manage/affiliates.php'), get_string('affiliate_added', 'local_payid'), null, \core\output\notification::NOTIFY_SUCCESS);
}

if ($action === 'paycommission' && $id > 0 && confirm_sesskey()) {
    $now = time();
    $DB->update_record('local_payid_commissions', (object)[
        'id' => $id,
        'status' => 'paid',
        'timepaid' => $now,
        'timemodified' => $now,
    ]);
    redirect(new moodle_url('/local/payid/manage/affiliates.php'), get_string('commission_paid', 'local_payid'), null, \core\output\notification::NOTIFY_SUCCESS);
}

if ($action === 'toggle' && $id > 0 && confirm_sesskey()) {
    $aff = $DB->get_record('local_payid_affiliates', ['id' => $id], '*', MUST_EXIST);
    $DB->set_field('local_payid_affiliates', 'enabled', $aff->enabled ? 0 : 1, ['id' => $id]);
    redirect(new moodle_url('/local/payid/manage/affiliates.php'));
}

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/manage/affiliates.php'));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('manageaffiliates', 'local_payid'));
$PAGE->set_heading(get_string('manageaffiliates', 'local_payid'));

echo $OUTPUT->header();
echo catalog_manager::render_admin_tabs('affiliates');

// Add affiliate form.
$defaultrate = (float)(get_config('local_payid', 'affiliate_default_rate') ?: 10);
echo html_writer::start_div('card mb-4 shadow-sm');
echo html_writer::start_div('card-body');
echo html_writer::tag('h5', get_string('addaffiliate', 'local_payid'), ['class' => 'card-title']);
echo html_writer::start_tag('form', ['method' => 'post', 'class' => 'row g-2 align-items-end']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'addpartner']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::div('<label class="form-label small">' . get_string('email') . '</label><input type="email" name="email" class="form-control form-control-sm" required>', 'col-md-3');
echo html_writer::div('<label class="form-label small">' . get_string('referralcode', 'local_payid') . '</label><input type="text" name="code" class="form-control form-control-sm text-uppercase" placeholder="PARTNER1" required>', 'col-md-2');
echo html_writer::div('<label class="form-label small">' . get_string('commissionrate', 'local_payid') . '</label><input type="number" step="0.5" name="rate" value="' . $defaultrate . '" class="form-control form-control-sm" required>', 'col-md-2');
echo html_writer::div('<label class="form-label small">' . get_string('bankinfo', 'local_payid') . '</label><input type="text" name="bank_info" class="form-control form-control-sm" placeholder="BCA 12345678">', 'col-md-3');
echo html_writer::div('<button type="submit" class="btn btn-success btn-sm w-100">+ ' . get_string('add') . '</button>', 'col-md-2');
echo html_writer::end_tag('form');
echo html_writer::end_div();
echo html_writer::end_div();

// Partners table.
echo html_writer::tag('h4', get_string('affiliatepartners', 'local_payid'), ['class' => 'mb-2']);
$partners = $DB->get_records('local_payid_affiliates', null, 'id DESC');
if (empty($partners)) {
    echo $OUTPUT->notification(get_string('noaffiliates', 'local_payid'), 'info');
} else {
    $table = new html_table();
    $table->attributes['class'] = 'table table-striped table-sm align-middle mb-4';
    $table->head = [
        get_string('user'),
        get_string('referralcode', 'local_payid'),
        get_string('commissionrate', 'local_payid'),
        get_string('bankinfo', 'local_payid'),
        get_string('status'),
        get_string('actions'),
    ];
    foreach ($partners as $p) {
        $u = $DB->get_record('user', ['id' => $p->userid], 'id, firstname, lastname, email');
        $refurl = (new moodle_url('/local/payid/index.php', ['ref' => $p->code]))->out(false);
        $toggleurl = new moodle_url('/local/payid/manage/affiliates.php', ['action' => 'toggle', 'id' => $p->id, 'sesskey' => sesskey()]);
        $table->data[] = [
            $u ? fullname($u) . '<br><small class="text-muted">' . s($u->email) . '</small>' : '#' . $p->userid,
            '<code>' . s($p->code) . '</code><br><small class="text-muted">' . s($refurl) . '</small>',
            rtrim(rtrim(number_format((float)$p->commission_rate, 2), '0'), '.') . '%',
            s($p->bank_info ?: '-'),
            $p->enabled ? html_writer::span(get_string('enabled', 'local_payid'), 'badge bg-success') : html_writer::span(get_string('disabled'), 'badge bg-secondary'),
            html_writer::link($toggleurl, $p->enabled ? get_string('disable') : get_string('enable'), ['class' => 'btn btn-outline-warning btn-sm']),
        ];
    }
    echo html_writer::table($table);
}

// Commissions table.
echo html_writer::tag('h4', get_string('commissions', 'local_payid'), ['class' => 'mb-2']);
$comms = $DB->get_records('local_payid_commissions', null, 'timecreated DESC', '*', 0, 100);
if (empty($comms)) {
    echo $OUTPUT->notification(get_string('nocommissions', 'local_payid'), 'info');
} else {
    $table = new html_table();
    $table->attributes['class'] = 'table table-striped table-sm align-middle';
    $table->head = [
        get_string('referralcode', 'local_payid'),
        get_string('ordernumber', 'local_payid'),
        get_string('subtotal', 'local_payid'),
        get_string('commissionamount', 'local_payid'),
        get_string('status'),
        get_string('actions'),
    ];
    foreach ($comms as $c) {
        $aff = $DB->get_record('local_payid_affiliates', ['id' => $c->affiliate_id]);
        $ord = $DB->get_record('local_payid_orders', ['id' => $c->orderid], 'id, order_number');
        $act = '';
        if ($c->status === 'pending') {
            $payurl = new moodle_url('/local/payid/manage/affiliates.php', ['action' => 'paycommission', 'id' => $c->id, 'sesskey' => sesskey()]);
            $act = html_writer::link($payurl, get_string('markcommissionpaid', 'local_payid'), ['class' => 'btn btn-outline-success btn-sm']);
        }
        $table->data[] = [
            $aff ? '<code>' . s($aff->code) . '</code>' : '#' . $c->affiliate_id,
            $ord ? html_writer::link(new moodle_url('/local/payid/invoice.php', ['id' => $ord->id]), s($ord->order_number)) : '#' . $c->orderid,
            catalog_manager::format_idr((float)$c->order_amount),
            '<strong>' . catalog_manager::format_idr((float)$c->commission_amount) . '</strong>',
            s(strtoupper($c->status)),
            $act,
        ];
    }
    echo html_writer::table($table);
}

echo $OUTPUT->footer();
