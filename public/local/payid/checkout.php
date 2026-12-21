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
 * Checkout & Payment Gateway Selector Page (triggers core_payment modal).
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_payid\catalog_manager;
use local_payid\order_manager;

require_login();
$orderid = required_param('orderid', PARAM_INT);
$order = order_manager::get_order($orderid);

$context = context_system::instance();
require_capability('local/payid:purchase', $context);
if (!$order || ((int)$order->userid !== (int)$USER->id && !has_capability('local/payid:manageorders', $context))) {
    throw new moodle_exception('ordernotfound', 'local_payid');
}

// Actively sync payment status across all 5 gateways (handles localhost & delayed webhooks).
if (in_array($order->status, ['pending', 'waiting_payment'], true)) {
    order_manager::sync_order_payment_status((int)$order->id);
    $order = order_manager::get_order($orderid);
}

if ($order->status === 'paid') {
    redirect(new moodle_url('/local/payid/invoice.php', ['id' => $order->id, 'paid' => 1]));
}

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/checkout.php', ['orderid' => $orderid]));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('checkout', 'local_payid') . ' - ' . $order->order_number);
$PAGE->set_heading(get_string('checkout', 'local_payid'));
$PAGE->navbar->add(get_string('myorders', 'local_payid'), new moodle_url('/local/payid/orders.php'));
$PAGE->navbar->add($order->order_number);

$availablegateways = [];
if (in_array($order->status, ['pending', 'waiting_payment'], true)) {
    $availablegateways = \core_payment\helper::get_available_gateways('local_payid', 'order', (int)$order->id);
}

if (count($availablegateways) === 1) {
    $PAGE->requires->js_call_amd('local_payid/direct_pay', 'init');
} else {
    $PAGE->requires->js_call_amd('core_payment/gateways_modal', 'init');
}

echo $OUTPUT->header();

echo html_writer::start_div('row justify-content-center');
echo html_writer::start_div('col-lg-8');
echo html_writer::start_div('card shadow-sm');
echo html_writer::start_div('card-body');

echo html_writer::tag('h4', get_string('ordernumber', 'local_payid') . ': ' . s($order->order_number), ['class' => 'card-title']);
echo html_writer::tag('p', get_string('orderstatus', 'local_payid') . ': ' .
    html_writer::span(get_string('status_' . $order->status, 'local_payid'), 'badge bg-warning text-dark'), ['class' => 'mb-2']);
if (!empty($order->timeexpired) && in_array($order->status, ['pending', 'waiting_payment'], true)) {
    echo html_writer::div(
        get_string('paybefore', 'local_payid', userdate($order->timeexpired)),
        'alert alert-info py-2 px-3 small mb-3'
    );
}

// Line items.
$table = new html_table();
$table->attributes['class'] = 'table table-sm';
$table->head = [get_string('product', 'local_payid'), get_string('price', 'local_payid')];
foreach ($order->items as $item) {
    $table->data[] = [
        format_string($item->product_name),
        catalog_manager::format_idr((float)$item->price, $order->currency),
    ];
}
echo html_writer::table($table);

echo html_writer::start_div('border-top pt-3');
echo html_writer::div(get_string('subtotal', 'local_payid') . ': <strong>' . catalog_manager::format_idr((float)$order->subtotal, $order->currency) . '</strong>');
if ((float)$order->discount_amount > 0) {
    echo html_writer::div(get_string('discount', 'local_payid') . ': <strong class="text-success">- ' . catalog_manager::format_idr((float)$order->discount_amount, $order->currency) . '</strong>');
}
echo html_writer::div(get_string('total', 'local_payid') . ': <span class="fs-4 fw-bold text-primary">' . catalog_manager::format_idr((float)$order->total_amount, $order->currency) . '</span>', 'mt-2 mb-4');
echo html_writer::end_div();

if (in_array($order->status, ['pending', 'waiting_payment'], true)) {
    if (empty($availablegateways)) {
        echo $OUTPUT->notification(get_string('nogatewaysavailable', 'local_payid'), 'warning');
    } else {
        $description = get_string('paymentdescription', 'local_payid', $order->order_number);
        $params = \core_payment\helper::gateways_modal_link_params('local_payid', 'order', (int)$order->id, $description);
        $params['type'] = 'button';
        $params['class'] = 'btn btn-primary btn-lg w-100';

        // Auto-select and launch directly when only 1 payment gateway is active.
        if (count($availablegateways) === 1) {
            $singlegw = reset($availablegateways);
            $gwname = get_string('gatewayname', 'paygw_' . $singlegw);
            echo html_writer::div(
                get_string('autoselectedgateway', 'local_payid', s($gwname)),
                'small text-muted mb-2'
            );
            $params['data-action'] = 'local_payid/directPay';
            $params['data-gateway'] = $singlegw;
        }

        echo html_writer::tag('button', get_string('paynow', 'local_payid'), $params);
        echo html_writer::link(
            new moodle_url('/local/payid/checkout.php', ['orderid' => $order->id]),
            get_string('checkpaymentstatus', 'local_payid'),
            ['class' => 'btn btn-outline-secondary w-100 mt-2']
        );
    }
} else {
    echo $OUTPUT->notification(get_string('ordercannotbepaid', 'local_payid'), 'error');
}

echo html_writer::div(
    html_writer::link(new moodle_url('/local/payid/orders.php'), '&larr; ' . get_string('myorders', 'local_payid'), ['class' => 'btn btn-link mt-3']),
    'text-center'
);

echo html_writer::end_div();
echo html_writer::end_div();
echo html_writer::end_div();
echo html_writer::end_div();

echo $OUTPUT->footer();
