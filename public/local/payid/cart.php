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
 * Shopping Cart Page for local_payid.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_payid\cart_manager;
use local_payid\catalog_manager;
use local_payid\order_manager;

require_login();
if (isguestuser()) {
    redirect(new moodle_url(get_login_url()));
}

$action = optional_param('action', '', PARAM_ALPHA);
$productid = optional_param('productid', 0, PARAM_INT);
$couponcode = optional_param('coupon', '', PARAM_ALPHANUMEXT);

$context = context_system::instance();
require_capability('local/payid:purchase', $context);
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/cart.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('cart', 'local_payid'));
$PAGE->set_heading(get_string('cart', 'local_payid'));
$PAGE->navbar->add(get_string('catalog', 'local_payid'), new moodle_url('/local/payid/index.php'));
$PAGE->navbar->add(get_string('cart', 'local_payid'));

if ($action === 'buynow' && $productid > 0 && confirm_sesskey()) {
    try {
        // Deduplicate: reuse recent unpaid pending order for this exact single product (within 1 hour).
        $cutoff = time() - HOURSECS;
        $existingorder = $DB->get_record_sql(
            "SELECT o.id
               FROM {local_payid_orders} o
               JOIN {local_payid_order_items} oi ON oi.orderid = o.id
              WHERE o.userid = :userid
                AND o.status = 'pending'
                AND o.order_type = 'personal'
                AND o.timecreated >= :cutoff
                AND oi.productid = :productid
                AND (SELECT COUNT(oi2.id) FROM {local_payid_order_items} oi2 WHERE oi2.orderid = o.id) = 1
           ORDER BY o.id DESC",
            ['userid' => $USER->id, 'cutoff' => $cutoff, 'productid' => $productid],
            IGNORE_MULTIPLE
        );
        if ($existingorder) {
            redirect(new moodle_url('/local/payid/checkout.php', ['orderid' => $existingorder->id]));
        }

        cart_manager::add_item((int)$USER->id, $productid);
        $order = order_manager::create_order_from_cart((int)$USER->id, '');
        if ($order->status === 'paid') {
            redirect(
                new moodle_url('/local/payid/invoice.php', ['id' => $order->id, 'paid' => 1]),
                get_string('orderfreecompleted', 'local_payid'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
        }
        redirect(new moodle_url('/local/payid/checkout.php', ['orderid' => $order->id]));
    } catch (\moodle_exception $e) {
        redirect(new moodle_url('/local/payid/index.php'), $e->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
    }
}

if ($action === 'add' && $productid > 0 && confirm_sesskey()) {
    try {
        cart_manager::add_item((int)$USER->id, $productid);
        redirect(new moodle_url('/local/payid/cart.php'), get_string('addedtocart', 'local_payid'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (\moodle_exception $e) {
        redirect(new moodle_url('/local/payid/index.php'), $e->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
    }
}

if ($action === 'remove' && $productid > 0 && confirm_sesskey()) {
    cart_manager::remove_item((int)$USER->id, $productid);
    redirect(new moodle_url('/local/payid/cart.php'), get_string('removedfromcart', 'local_payid'), null, \core\output\notification::NOTIFY_INFO);
}

if ($action === 'clear' && confirm_sesskey()) {
    cart_manager::clear_cart((int)$USER->id);
    redirect(new moodle_url('/local/payid/cart.php'), get_string('cartcleared', 'local_payid'), null, \core\output\notification::NOTIFY_INFO);
}

if ($action === 'buyseats' && $productid > 0 && confirm_sesskey()) {
    $seats = optional_param('seats', 2, PARAM_INT);
    $bcompany = optional_param('buyer_company', '', PARAM_TEXT);
    $bnpwp = optional_param('buyer_npwp', '', PARAM_TEXT);
    $seatcoupon = optional_param('coupon', '', PARAM_ALPHANUMEXT);
    try {
        $order = order_manager::create_corporate_seats_order((int)$USER->id, $productid, $seats, $bcompany, $bnpwp, $seatcoupon);
        if ($order->status === 'paid') {
            redirect(new moodle_url('/local/payid/invoice.php', ['id' => $order->id, 'paid' => 1]));
        }
        redirect(new moodle_url('/local/payid/checkout.php', ['orderid' => $order->id]));
    } catch (\moodle_exception $e) {
        redirect(new moodle_url('/local/payid/product.php', ['id' => $productid]), $e->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
    }
}

if ($action === 'checkout' && confirm_sesskey()) {
    $bcompany = optional_param('buyer_company', '', PARAM_TEXT);
    $bnpwp = optional_param('buyer_npwp', '', PARAM_TEXT);
    try {
        $order = order_manager::create_order_from_cart((int)$USER->id, $couponcode, $bcompany, $bnpwp);
        if ($order->status === 'paid') {
            redirect(
                new moodle_url('/local/payid/invoice.php', ['id' => $order->id, 'paid' => 1]),
                get_string('orderfreecompleted', 'local_payid'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
        }
        redirect(new moodle_url('/local/payid/checkout.php', ['orderid' => $order->id]));
    } catch (\moodle_exception $e) {
        \core\notification::error($e->getMessage());
    }
}

$calc = cart_manager::calculate_totals((int)$USER->id, $couponcode);

echo $OUTPUT->header();

if (empty($calc['items'])) {
    echo $OUTPUT->notification(get_string('cartempty', 'local_payid'), 'info');
    echo html_writer::link(new moodle_url('/local/payid/index.php'), get_string('browsecatalog', 'local_payid'), ['class' => 'btn btn-primary']);
    echo $OUTPUT->footer();
    exit;
}

echo html_writer::start_div('row g-4');

// Cart items table.
echo html_writer::start_div('col-lg-8');
$table = new html_table();
$table->attributes['class'] = 'table table-hover align-middle';
$table->head = [
    get_string('product', 'local_payid'),
    get_string('accessduration', 'local_payid'),
    get_string('price', 'local_payid'),
    get_string('actions'),
];

foreach ($calc['items'] as $item) {
    $detailurl = new moodle_url('/local/payid/product.php', ['id' => $item->id]);
    $removeurl = new moodle_url('/local/payid/cart.php', [
        'action' => 'remove',
        'productid' => $item->id,
        'sesskey' => sesskey(),
    ]);
    $courseinfo = count($item->courses) . ' ' . get_string('courses');
    $prodcell = html_writer::link($detailurl, format_string($item->name), ['class' => 'fw-bold text-decoration-none']) .
        html_writer::div(s($courseinfo), 'small text-muted');

    $table->data[] = [
        $prodcell,
        s(catalog_manager::format_duration((int)$item->duration_value, (string)$item->duration_unit)),
        catalog_manager::format_idr((float)$item->price, $item->currency),
        html_writer::link($removeurl, get_string('remove'), ['class' => 'btn btn-outline-danger btn-sm']),
    ];
}
echo html_writer::table($table);

echo html_writer::div(
    html_writer::link(new moodle_url('/local/payid/index.php'), '&larr; ' . get_string('continueshopping', 'local_payid'), ['class' => 'btn btn-outline-secondary btn-sm']) . ' ' .
    html_writer::link(new moodle_url('/local/payid/cart.php', ['action' => 'clear', 'sesskey' => sesskey()]), get_string('clearcart', 'local_payid'), ['class' => 'btn btn-outline-danger btn-sm']),
    'd-flex justify-content-between mt-3'
);
echo html_writer::end_div();

// Summary & Coupon card.
echo html_writer::start_div('col-lg-4');
echo html_writer::start_div('card shadow-sm');
echo html_writer::start_div('card-body');
echo html_writer::tag('h5', get_string('ordersummary', 'local_payid'), ['class' => 'card-title mb-3']);

// Coupon form.
echo html_writer::start_tag('form', ['method' => 'get', 'action' => $PAGE->url->out_omit_querystring(), 'class' => 'mb-3']);
echo html_writer::tag('label', get_string('couponcode', 'local_payid'), ['class' => 'form-label small']);
echo html_writer::start_div('input-group input-group-sm');
echo html_writer::empty_tag('input', [
    'type' => 'text',
    'name' => 'coupon',
    'value' => $couponcode,
    'class' => 'form-control',
    'placeholder' => get_string('couponplaceholder', 'local_payid'),
]);
echo html_writer::tag('button', get_string('applycoupon', 'local_payid'), ['type' => 'submit', 'class' => 'btn btn-outline-primary']);
echo html_writer::end_div();
echo html_writer::end_tag('form');

if ($calc['couponerror'] !== null) {
    echo html_writer::div(s($calc['couponerror']), 'alert alert-danger py-1 px-2 small');
} else if ($calc['coupon'] !== null) {
    echo html_writer::div(get_string('couponapplied', 'local_payid', s($calc['coupon']->code)), 'alert alert-success py-1 px-2 small');
}

echo html_writer::start_div('d-flex justify-content-between mb-2');
echo html_writer::span(get_string('subtotal', 'local_payid'));
echo html_writer::span(catalog_manager::format_idr($calc['subtotal'], $calc['currency']));
echo html_writer::end_div();

if ($calc['discount'] > 0) {
    echo html_writer::start_div('d-flex justify-content-between mb-2 text-success');
    echo html_writer::span(get_string('discount', 'local_payid'));
    echo html_writer::span('- ' . catalog_manager::format_idr($calc['discount'], $calc['currency']));
    echo html_writer::end_div();
}

if (!empty($calc['tax_amount']) && $calc['tax_amount'] > 0) {
    echo html_writer::start_div('d-flex justify-content-between mb-2 text-muted');
    echo html_writer::span(s($calc['tax_label']) . ' (' . rtrim(rtrim(number_format((float)$calc['tax_rate'], 2), '0'), '.') . '%)');
    echo html_writer::span(catalog_manager::format_idr($calc['tax_amount'], $calc['currency']));
    echo html_writer::end_div();
}

echo html_writer::tag('hr', '');
echo html_writer::start_div('d-flex justify-content-between fs-5 fw-bold mb-3');
echo html_writer::span(get_string('total', 'local_payid'));
echo html_writer::span(catalog_manager::format_idr($calc['total'], $calc['currency']), 'text-primary');
echo html_writer::end_div();

// Proceed to checkout form (with optional B2B Company & NPWP fields).
echo html_writer::start_tag('form', ['method' => 'post', 'action' => $PAGE->url->out_omit_querystring()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'checkout']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'coupon', 'value' => $calc['coupon'] ? $calc['coupon']->code : '']);
echo html_writer::div('<input type="text" name="buyer_company" class="form-control form-control-sm" placeholder="' . s(get_string('buyercompanyplaceholder', 'local_payid')) . '">', 'mb-2');
echo html_writer::div('<input type="text" name="buyer_npwp" class="form-control form-control-sm" placeholder="' . s(get_string('buyernpwpplaceholder', 'local_payid')) . '">', 'mb-3');
echo html_writer::tag('button', get_string('proceedtocheckout', 'local_payid'), ['type' => 'submit', 'class' => 'btn btn-primary w-100']);
echo html_writer::end_tag('form');

echo html_writer::end_div();
echo html_writer::end_div();
echo html_writer::end_div();

echo html_writer::end_div();

echo $OUTPUT->footer();
