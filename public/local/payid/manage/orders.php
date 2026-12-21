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
 * Admin Orders & Transactions Management + CSV Export.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use local_payid\catalog_manager;
use local_payid\order_manager;

require_login();
$context = context_system::instance();
require_capability('local/payid:viewreports', $context);

$status = optional_param('status', '', PARAM_ALPHAEXT);
$export = optional_param('export', '', PARAM_ALPHA);
$action = optional_param('action', '', PARAM_ALPHA);
$orderid = optional_param('orderid', 0, PARAM_INT);
$page = optional_param('page', 0, PARAM_INT);
$perpage = 50;

if ($action === 'sync' && $orderid > 0 && confirm_sesskey() && has_capability('local/payid:manageorders', $context)) {
    $paid = order_manager::sync_order_payment_status($orderid);
    $msg = $paid ? get_string('syncpaid', 'local_payid') : get_string('syncstillwaiting', 'local_payid');
    redirect(new moodle_url('/local/payid/manage/orders.php'), $msg, null, $paid ? \core\output\notification::NOTIFY_SUCCESS : \core\output\notification::NOTIFY_INFO);
}

if ($action === 'markpaid' && $orderid > 0 && confirm_sesskey() && has_capability('local/payid:manageorders', $context)) {
    order_manager::deliver_order($orderid, 0, (int)$USER->id, 'manual');
    redirect(new moodle_url('/local/payid/manage/orders.php'), get_string('ordermarkedpaid', 'local_payid'), null, \core\output\notification::NOTIFY_SUCCESS);
}

if ($action === 'revoke' && $orderid > 0 && confirm_sesskey() && has_capability('local/payid:manageorders', $context)) {
    order_manager::revoke_order($orderid, 'Admin action by ' . fullname($USER));
    redirect(new moodle_url('/local/payid/manage/orders.php'), get_string('orderrevoked', 'local_payid'), null, \core\output\notification::NOTIFY_WARNING);
}

$params = [];
$where = '1=1';
if ($status !== '') {
    $where .= ' AND status = :status';
    $params['status'] = $status;
}

$totalcount = $DB->count_records_select('local_payid_orders', $where, $params);

if ($export === 'csv') {
    $allorders = $DB->get_records_select('local_payid_orders', $where, $params, 'timecreated DESC');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="payid_orders_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Order Number', 'User ID', 'Subtotal', 'Discount', 'Total', 'Currency', 'Gateway', 'Status', 'Created', 'Paid At']);
    foreach ($allorders as $o) {
        fputcsv($out, array_map([catalog_manager::class, 'sanitize_csv_cell'], [
            $o->order_number,
            $o->userid,
            $o->subtotal,
            $o->discount_amount,
            $o->total_amount,
            $o->currency,
            $o->gateway,
            $o->status,
            date('Y-m-d H:i:s', (int)$o->timecreated),
            $o->timepaid ? date('Y-m-d H:i:s', (int)$o->timepaid) : '',
        ]));
    }
    fclose($out);
    exit;
}

$orders = $DB->get_records_select('local_payid_orders', $where, $params, 'timecreated DESC', '*', $page * $perpage, $perpage);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/manage/orders.php', array_filter(['status' => $status])));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('manageorders', 'local_payid'));
$PAGE->set_heading(get_string('manageorders', 'local_payid'));

echo $OUTPUT->header();

echo catalog_manager::render_admin_tabs('orders');

echo html_writer::start_div('d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3');
echo html_writer::div(
    html_writer::link(new moodle_url('/local/payid/manage/orders.php', array_filter(['status' => $status, 'export' => 'csv'])), get_string('exportcsv', 'local_payid'), ['class' => 'btn btn-outline-primary btn-sm'])
);

$statusopts = [
    '' => get_string('filter_all', 'local_payid'),
    'paid' => get_string('status_paid', 'local_payid'),
    'pending' => get_string('status_pending', 'local_payid'),
    'waiting_payment' => get_string('status_waiting_payment', 'local_payid'),
    'expired' => get_string('status_expired', 'local_payid'),
    'failed' => get_string('status_failed', 'local_payid'),
    'refunded' => get_string('status_refunded', 'local_payid'),
];
echo html_writer::start_tag('form', ['method' => 'get', 'class' => 'd-flex gap-2']);
echo html_writer::select($statusopts, 'status', $status, false, ['class' => 'form-select form-select-sm', 'style' => 'width:auto;']);
echo html_writer::tag('button', get_string('filter'), ['type' => 'submit', 'class' => 'btn btn-outline-secondary btn-sm']);
echo html_writer::end_tag('form');
echo html_writer::end_div();

if (empty($orders)) {
    echo $OUTPUT->notification(get_string('noorders', 'local_payid'), 'info');
} else {
    $canmanage = has_capability('local/payid:manageorders', $context);
    $table = new html_table();
    $table->attributes['class'] = 'table table-striped table-sm align-middle';
    $table->head = [
        get_string('ordernumber', 'local_payid'),
        get_string('user'),
        get_string('total', 'local_payid'),
        get_string('gateway', 'local_payid'),
        get_string('status'),
        get_string('date'),
        get_string('actions'),
    ];
    foreach ($orders as $o) {
        $u = $DB->get_record('user', ['id' => $o->userid], 'id, firstname, lastname, email');
        $acts = html_writer::link(new moodle_url('/local/payid/invoice.php', ['id' => $o->id]), get_string('viewinvoice', 'local_payid'), ['class' => 'btn btn-outline-secondary btn-sm me-1']) .
            html_writer::link(new moodle_url('/local/payid/manage/order_webhook.php', ['orderid' => $o->id]), get_string('webhooks', 'local_payid'), ['class' => 'btn btn-outline-info btn-sm me-1']);
        if ($canmanage && in_array($o->status, ['pending', 'waiting_payment'], true)) {
            $acts .= html_writer::link(
                new moodle_url('/local/payid/manage/orders.php', ['action' => 'sync', 'orderid' => $o->id, 'sesskey' => sesskey()]),
                get_string('syncstatus', 'local_payid'),
                ['class' => 'btn btn-outline-primary btn-sm me-1']
            );
        }
        if ($canmanage && in_array($o->status, ['pending', 'waiting_payment', 'expired'], true)) {
            $acts .= html_writer::link(
                new moodle_url('/local/payid/manage/orders.php', ['action' => 'markpaid', 'orderid' => $o->id, 'sesskey' => sesskey()]),
                get_string('markpaid', 'local_payid'),
                [
                    'class' => 'btn btn-outline-success btn-sm me-1',
                    'onclick' => 'return confirm(' . json_encode(get_string('confirmmarkpaid', 'local_payid')) . ');',
                ]
            );
        }
        if ($canmanage && $o->status === 'paid') {
            $acts .= html_writer::link(
                new moodle_url('/local/payid/manage/orders.php', ['action' => 'revoke', 'orderid' => $o->id, 'sesskey' => sesskey()]),
                get_string('revokeaccess', 'local_payid'),
                [
                    'class' => 'btn btn-outline-danger btn-sm',
                    'onclick' => 'return confirm(' . json_encode(get_string('confirmrevoke', 'local_payid')) . ');',
                ]
            );
        }
        $table->data[] = [
            html_writer::tag('strong', s($o->order_number)),
            $u ? fullname($u) . '<br><small class="text-muted">' . s($u->email) . '</small>' : '#' . $o->userid,
            catalog_manager::format_idr((float)$o->total_amount, $o->currency),
            s($o->gateway ?: '-'),
            get_string('status_' . $o->status, 'local_payid'),
            userdate($o->timecreated),
            $acts,
        ];
    }
    echo html_writer::table($table);
    echo $OUTPUT->paging_bar($totalcount, $page, $perpage, $PAGE->url);
}

echo $OUTPUT->footer();
