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
 * Printable Invoice Page for local_payid.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_payid\catalog_manager;
use local_payid\order_manager;

require_login();
$id = required_param('id', PARAM_INT);
$paidnotice = optional_param('paid', 0, PARAM_INT);
$exportseats = optional_param('exportseats', 0, PARAM_INT);

$order = order_manager::get_order($id);
$context = context_system::instance();

if (!$order || ((int)$order->userid !== (int)$USER->id && !has_capability('local/payid:viewreports', $context))) {
    throw new moodle_exception('ordernotfound', 'local_payid');
}

// Export corporate seat vouchers CSV directly for the buyer.
if ($exportseats && $order->status === 'paid' && !empty($order->seat_batch_id)) {
    $seatvouchers = $DB->get_records('local_payid_vouchers', ['batch_id' => $order->seat_batch_id], 'id ASC');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="SeatVouchers-' . preg_replace('/[^A-Za-z0-9\-_]/', '', $order->order_number) . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Voucher Code', 'Used', 'Max Uses', 'Redeem URL']);
    $redeemurl = (new moodle_url('/local/payid/redeem.php'))->out(false);
    foreach ($seatvouchers as $sv) {
        fputcsv($out, array_map([catalog_manager::class, 'sanitize_csv_cell'], [$sv->code, $sv->used_count, $sv->max_uses, $redeemurl]));
    }
    fclose($out);
    exit;
}

// Actively sync payment status across all 5 gateways if returning before webhook arrives.
if (in_array($order->status, ['pending', 'waiting_payment'], true)) {
    order_manager::sync_order_payment_status((int)$order->id);
    $order = order_manager::get_order($id);
}

$buyer = $DB->get_record('user', ['id' => $order->userid], '*', MUST_EXIST);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/invoice.php', ['id' => $id]));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('invoice', 'local_payid') . ' ' . $order->order_number);
$PAGE->set_heading(get_string('invoice', 'local_payid'));

echo $OUTPUT->header();

if ($paidnotice && $order->status === 'paid') {
    echo $OUTPUT->notification(get_string('paymentcompletednotice', 'local_payid'), 'success');
}

$companyname = get_config('local_payid', 'companyname') ?: $SITE->fullname;
$companyaddress = get_config('local_payid', 'companyaddress') ?: '';
$companyemail = trim((string)(get_config('local_payid', 'companyemail') ?: ''));
$companyphone = trim((string)(get_config('local_payid', 'companyphone') ?: ''));
$companycontacts = [];
if ($companyemail !== '') {
    $companycontacts[] = 'Email: ' . s($companyemail);
}
if ($companyphone !== '') {
    $companycontacts[] = 'WA: ' . s($companyphone);
}
$companycontactline = implode(' &bull; ', $companycontacts);
$logourl = \local_payid\invoice_pdf_generator::resolve_logo_url();

echo html_writer::start_div('card shadow-sm payid-invoice');
echo html_writer::start_div('card-body p-4');

echo html_writer::start_div('d-flex justify-content-between flex-wrap mb-4');
echo html_writer::div(
    ($logourl ? '<img src="' . s($logourl) . '" alt="' . s($companyname) . '" style="max-height:42px;margin-bottom:8px;"><br>' : '') .
    html_writer::tag('h3', format_string($companyname), ['class' => 'mb-1']) .
    ($companyaddress ? html_writer::tag('div', nl2br(s($companyaddress)), ['class' => 'text-muted small']) : '') .
    ($companycontactline ? html_writer::tag('div', $companycontactline, ['class' => 'text-muted small mt-1']) : '')
);
echo html_writer::div(
    html_writer::tag('h4', 'INVOICE', ['class' => 'mb-1 text-end']) .
    html_writer::tag('div', '<strong>#' . s($order->order_number) . '</strong>', ['class' => 'text-end']) .
    html_writer::tag('div', userdate($order->timecreated), ['class' => 'text-muted small text-end'])
);
echo html_writer::end_div();

echo html_writer::start_div('row mb-4');
$b2binfo = '';
if (!empty($order->buyer_company)) {
    $b2binfo .= '<br>' . s($order->buyer_company);
}
if (!empty($order->buyer_npwp)) {
    $b2binfo .= '<br>NPWP: ' . s($order->buyer_npwp);
}
echo html_writer::div(
    html_writer::tag('strong', get_string('billedto', 'local_payid')) . '<br>' .
    fullname($buyer) . '<br>' . s($buyer->email) . $b2binfo,
    'col-md-6'
);
echo html_writer::div(
    html_writer::tag('strong', get_string('orderstatus', 'local_payid')) . ': ' .
    html_writer::span(get_string('status_' . $order->status, 'local_payid'), 'badge ' . ($order->status === 'paid' ? 'bg-success' : 'bg-warning text-dark')) . '<br>' .
    ($order->gateway ? html_writer::tag('span', get_string('gateway', 'local_payid') . ': ' . s(strtoupper($order->gateway)), ['class' => 'small']) . '<br>' : '') .
    ($order->timepaid ? html_writer::tag('span', get_string('paidat', 'local_payid') . ': ' . userdate($order->timepaid), ['class' => 'small']) : ''),
    'col-md-6 text-md-end'
);
echo html_writer::end_div();

$table = new html_table();
$table->attributes['class'] = 'table table-bordered';
$table->head = [get_string('product', 'local_payid'), get_string('type', 'local_payid'), get_string('price', 'local_payid')];
foreach ($order->items as $item) {
    $table->data[] = [
        format_string($item->product_name),
        get_string('type_' . $item->product_type, 'local_payid'),
        catalog_manager::format_idr((float)$item->price, $order->currency),
    ];
}
echo html_writer::table($table);

echo html_writer::start_div('text-end mt-3');
echo html_writer::div(get_string('subtotal', 'local_payid') . ': ' . catalog_manager::format_idr((float)$order->subtotal, $order->currency));
if ((float)$order->discount_amount > 0) {
    echo html_writer::div(get_string('discount', 'local_payid') . ': - ' . catalog_manager::format_idr((float)$order->discount_amount, $order->currency), 'text-success');
}
if (!empty($order->tax_amount) && (float)$order->tax_amount > 0) {
    $taxlabel = get_config('local_payid', 'tax_label') ?: 'PPN';
    echo html_writer::div(s($taxlabel) . ' (' . rtrim(rtrim(number_format((float)$order->tax_rate, 2), '0'), '.') . '%): ' . catalog_manager::format_idr((float)$order->tax_amount, $order->currency));
}
echo html_writer::div('<strong>' . get_string('total', 'local_payid') . ': ' . catalog_manager::format_idr((float)$order->total_amount, $order->currency) . '</strong>', 'fs-5 mt-1');
echo html_writer::end_div();

if ($order->status === 'paid' && !empty($order->seat_batch_id)) {
    $seatvouchers = $DB->get_records('local_payid_vouchers', ['batch_id' => $order->seat_batch_id], 'id ASC');
    echo html_writer::tag('hr', '');
    echo html_writer::start_div('d-flex justify-content-between align-items-center mb-2');
    echo html_writer::tag('h5', get_string('corporateseatvouchers', 'local_payid') . ' (' . count($seatvouchers) . ')', ['class' => 'mb-0']);
    echo html_writer::link(
        new moodle_url('/local/payid/invoice.php', ['id' => $order->id, 'exportseats' => 1]),
        get_string('downloadseatscsv', 'local_payid'),
        ['class' => 'btn btn-outline-success btn-sm d-print-none']
    );
    echo html_writer::end_div();
    echo html_writer::start_div('d-flex flex-wrap gap-2 mb-3');
    foreach ($seatvouchers as $sv) {
        echo html_writer::tag('span', '<code>' . s($sv->code) . '</code>', ['class' => 'badge bg-light text-dark border p-2']);
    }
    echo html_writer::end_div();
}

if ($order->status === 'paid' && !empty($order->enrol_logs)) {
    echo html_writer::tag('hr', '');
    echo html_writer::tag('h5', get_string('activatedcourses', 'local_payid'));
    echo html_writer::start_tag('ul', ['class' => 'list-group mb-3']);
    foreach ($order->enrol_logs as $log) {
        if ($log->action === 'revoke') {
            continue;
        }
        $c = $DB->get_record('course', ['id' => $log->courseid], 'id, fullname');
        if (!$c) {
            continue;
        }
        $exp = !empty($log->timeend) ? userdate($log->timeend) : get_string('duration_lifetime', 'local_payid');
        echo html_writer::tag('li',
            html_writer::link(new moodle_url('/course/view.php', ['id' => $c->id]), format_string($c->fullname), ['class' => 'fw-bold']) .
            ' &mdash; ' . get_string('validuntil', 'local_payid') . ': ' . $exp,
            ['class' => 'list-group-item']
        );
    }
    echo html_writer::end_tag('ul');
}

echo html_writer::start_div('d-flex justify-content-between mt-4 d-print-none flex-wrap gap-2');
echo html_writer::link(new moodle_url('/local/payid/orders.php'), '&larr; ' . get_string('myorders', 'local_payid'), ['class' => 'btn btn-outline-secondary']);
echo html_writer::div(
    html_writer::link(
        new moodle_url('/local/payid/invoice_pdf.php', ['id' => $order->id]),
        get_string('downloadpdf', 'local_payid'),
        ['class' => 'btn btn-outline-primary me-2']
    ) .
    html_writer::tag('button', get_string('printinvoice', 'local_payid'), [
        'type' => 'button',
        'class' => 'btn btn-primary',
        'onclick' => 'window.print()',
    ])
);
echo html_writer::end_div();

echo html_writer::end_div();
echo html_writer::end_div();

echo $OUTPUT->footer();
