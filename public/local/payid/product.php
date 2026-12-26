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
 * Product / Course Package Detail Page.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_payid\affiliate_manager;
use local_payid\catalog_manager;
use local_payid\subscription_manager;

affiliate_manager::capture_referral_from_request();

$id = required_param('id', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHANUMEXT);
$product = catalog_manager::get_product($id, MUST_EXIST);

$context = context_system::instance();
if ($product->status !== 'active' && !has_capability('local/payid:manageproducts', $context)) {
    throw new moodle_exception('productnotavailable', 'local_payid');
}

// Handle direct subscription action for product-linked subscription plans.
if ($action === 'subscribe_product') {
    require_login();
    require_sesskey();
    $mode = (string)($product->purchase_mode ?? 'one_time');
    if ($mode === 'one_time' || empty($product->linked_planid)) {
        throw new moodle_exception('plannotfound', 'local_payid');
    }
    $order = subscription_manager::create_subscription_order((int)$USER->id, (int)$product->linked_planid);
    if ($order->status === 'paid') {
        redirect(
            new moodle_url('/local/payid/subscriptions.php'),
            get_string('subactivated', 'local_payid'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    redirect(new moodle_url('/local/payid/checkout.php', ['orderid' => $order->id]));
}
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/product.php', ['id' => $id]));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(format_string($product->name));
$PAGE->set_heading(format_string($product->name));
$PAGE->navbar->add(get_string('catalog', 'local_payid'), new moodle_url('/local/payid/index.php'));
$PAGE->navbar->add(format_string($product->name));

echo $OUTPUT->header();

$durationlabel = catalog_manager::format_duration((int)$product->duration_value, (string)$product->duration_unit);
$priceformatted = catalog_manager::format_idr((float)$product->price, $product->currency);
$purchasemode = (string)($product->purchase_mode ?? 'one_time');
$hassub = ($purchasemode !== 'one_time' && !empty($product->linked_planid) && (float)($product->sub_price ?? 0) > 0);
$hasonetime = ($purchasemode !== 'subscription');
$subpriceformatted = $hassub ? catalog_manager::format_idr((float)$product->sub_price, $product->currency) : '';
$subintervallabel = $hassub ? subscription_manager::format_interval((int)($product->sub_interval_count ?? 1), (string)($product->sub_interval ?? 'month')) : '';
$soldout = catalog_manager::is_sold_out($product);
$islogged = (isloggedin() && !isguestuser());
$owned = $islogged && catalog_manager::user_owns_product((int)$USER->id, $product);
$activesub = ($islogged && $hassub)
    ? subscription_manager::get_user_active_subscription_for_plan((int)$USER->id, (int)$product->linked_planid)
    : false;

echo html_writer::start_div('row g-4');

// Left column: cover image, description & included courses.
echo html_writer::start_div('col-lg-8');
$imgurl = catalog_manager::get_product_image_url((int)$product->id, $product->courses);
if ($imgurl) {
    echo html_writer::empty_tag('img', [
        'src' => $imgurl,
        'alt' => format_string($product->name),
        'class' => 'img-fluid rounded shadow-sm mb-4 w-100',
        'style' => 'max-height:320px;object-fit:cover;',
    ]);
}
echo html_writer::start_div('card mb-4');
echo html_writer::start_div('card-body');
echo html_writer::tag('h4', get_string('description'), ['class' => 'card-title']);
echo format_text(catalog_manager::get_localized_description($product), $product->descriptionformat, ['context' => $context]);
echo html_writer::end_div();
echo html_writer::end_div();

echo html_writer::start_div('card');
echo html_writer::start_div('card-body');
echo html_writer::tag('h4', get_string('includedcourses', 'local_payid') . ' (' . count($product->courses) . ')', ['class' => 'card-title mb-3']);
echo html_writer::start_tag('ul', ['class' => 'list-group list-group-flush']);
foreach ($product->courses as $c) {
    $courseurl = new moodle_url('/course/view.php', ['id' => $c->id]);
    $item = html_writer::tag('strong', html_writer::link($courseurl, format_string($c->fullname)));
    if (!empty($c->summary)) {
        $item .= html_writer::div(shorten_text(strip_tags(format_text($c->summary, $c->summaryformat)), 180), 'text-muted small mt-1');
    }
    echo html_writer::tag('li', $item, ['class' => 'list-group-item px-0']);
}
echo html_writer::end_tag('ul');
echo html_writer::end_div();
echo html_writer::end_div();
echo html_writer::end_div();

// Right column: pricing & purchase card.
echo html_writer::start_div('col-lg-4');
echo html_writer::start_div('card shadow-sm');
echo html_writer::start_div('card-body');

$typebadge = $product->type === 'bundle'
    ? html_writer::span(get_string('type_bundle', 'local_payid'), 'badge bg-info text-dark mb-2')
    : html_writer::span(get_string('type_single', 'local_payid'), 'badge bg-secondary mb-2');
if ($hassub) {
    $typebadge .= ' ' . html_writer::span(get_string('purchasemode_subscription', 'local_payid'), 'badge bg-primary-subtle text-primary border mb-2');
}
echo html_writer::div($typebadge);

if ($purchasemode === 'subscription' && $hassub) {
    echo html_writer::tag('div', $subpriceformatted . ' ' . html_writer::span($subintervallabel, 'fs-6 fw-normal text-muted'), ['class' => 'fs-3 fw-bold text-primary']);
    echo html_writer::tag('hr', '');
    echo html_writer::tag('p', '<strong>' . get_string('subinterval', 'local_payid') . ':</strong> ' . s(ltrim($subintervallabel, '/ ')), ['class' => 'mb-2']);
    echo html_writer::tag('p', '<strong>' . get_string('productcode', 'local_payid') . ':</strong> ' . s($product->code), ['class' => 'mb-3 small text-muted']);
} else if ($purchasemode === 'both' && $hassub) {
    echo html_writer::tag('p', '<strong>' . get_string('productcode', 'local_payid') . ':</strong> ' . s($product->code), ['class' => 'mb-3 small text-muted']);
} else {
    echo html_writer::tag('div', $priceformatted, ['class' => 'fs-3 fw-bold text-primary']);
    if (!empty($product->compare_price) && (float)$product->compare_price > (float)$product->price) {
        $pct = (int)round(((float)$product->compare_price - (float)$product->price) / (float)$product->compare_price * 100);
        echo html_writer::div(
            html_writer::tag('del', catalog_manager::format_idr((float)$product->compare_price, $product->currency), ['class' => 'text-muted me-2']) .
            ($pct > 0 ? html_writer::span(get_string('savepercent', 'local_payid', $pct), 'badge bg-danger') : '')
        );
    }
    echo html_writer::tag('hr', '');
    echo html_writer::tag('p', '<strong>' . get_string('accessduration', 'local_payid') . ':</strong> ' . s($durationlabel), ['class' => 'mb-2']);
    echo html_writer::tag('p', '<strong>' . get_string('productcode', 'local_payid') . ':</strong> ' . s($product->code), ['class' => 'mb-3 small text-muted']);
}

if ($owned || $activesub) {
    echo html_writer::div(get_string('alreadyownednotice', 'local_payid'), 'alert alert-success py-2 px-3 small mb-2');
    $firstcourse = reset($product->courses);
    $openurl = (count($product->courses) === 1 && $firstcourse)
        ? new moodle_url('/course/view.php', ['id' => $firstcourse->id])
        : new moodle_url('/my/courses.php');
    echo html_writer::link($openurl, get_string('opencourse', 'local_payid'), ['class' => 'btn btn-success w-100 mb-2']);
    if ($activesub) {
        echo html_writer::link(
            new moodle_url('/local/payid/subscriptions.php'),
            get_string('mysubscriptions', 'local_payid'),
            ['class' => 'btn btn-outline-primary w-100']
        );
    }
} else if ($soldout) {
    echo html_writer::tag('button', get_string('soldout', 'local_payid'), ['class' => 'btn btn-secondary w-100', 'disabled' => 'disabled']);
} else if ($islogged) {
    $subscribeurl = new moodle_url('/local/payid/product.php', [
        'id' => $product->id,
        'action' => 'subscribe_product',
        'sesskey' => sesskey(),
    ]);
    $buynowurl = new moodle_url('/local/payid/cart.php', [
        'action' => 'buynow',
        'productid' => $product->id,
        'sesskey' => sesskey(),
    ]);
    $addurl = new moodle_url('/local/payid/cart.php', [
        'action' => 'add',
        'productid' => $product->id,
        'sesskey' => sesskey(),
    ]);

    if ($purchasemode === 'both' && $hassub) {
        // Option 1 (Prioritized): Recurring subscription box.
        echo html_writer::start_div('border border-primary rounded p-3 mb-3 bg-light');
        echo html_writer::div(get_string('subscriptionoption', 'local_payid'), 'small fw-semibold text-uppercase text-primary mb-1');
        echo html_writer::div($subpriceformatted . ' ' . html_writer::span($subintervallabel, 'fs-6 fw-normal text-muted'), 'fs-4 fw-bold text-dark mb-2');
        echo html_writer::link($subscribeurl, get_string('subscribenow', 'local_payid'), ['class' => 'btn btn-primary w-100']);
        echo html_writer::end_div();

        // Option 2: One-time purchase box.
        echo html_writer::start_div('border rounded p-3 mb-3');
        echo html_writer::div(get_string('onetimeoption', 'local_payid'), 'small fw-semibold text-uppercase text-muted mb-1');
        echo html_writer::div($priceformatted, 'fs-4 fw-bold text-dark');
        if (!empty($product->compare_price) && (float)$product->compare_price > (float)$product->price) {
            $pct = (int)round(((float)$product->compare_price - (float)$product->price) / (float)$product->compare_price * 100);
            echo html_writer::div(
                html_writer::tag('del', catalog_manager::format_idr((float)$product->compare_price, $product->currency), ['class' => 'text-muted small me-2']) .
                ($pct > 0 ? html_writer::span(get_string('savepercent', 'local_payid', $pct), 'badge bg-danger') : ''),
                'mb-1'
            );
        }
        echo html_writer::div(get_string('accessduration', 'local_payid') . ': ' . s($durationlabel), 'small text-muted mb-2');
        echo html_writer::link($buynowurl, get_string('buynow', 'local_payid'), ['class' => 'btn btn-outline-primary w-100 mb-2']);
        echo html_writer::link($addurl, get_string('addtocart', 'local_payid'), ['class' => 'btn btn-outline-secondary btn-sm w-100']);
        echo html_writer::end_div();
    } else if ($purchasemode === 'subscription' && $hassub) {
        echo html_writer::link($subscribeurl, get_string('subscribenow', 'local_payid'), ['class' => 'btn btn-primary w-100 mb-2']);
    } else {
        echo html_writer::link($buynowurl, get_string('buynow', 'local_payid'), ['class' => 'btn btn-primary w-100 mb-2']);
        echo html_writer::link($addurl, get_string('addtocart', 'local_payid'), ['class' => 'btn btn-outline-primary w-100 mb-2']);
    }

    if ($hasonetime) {
        echo html_writer::link(new moodle_url('/local/payid/redeem.php'), get_string('havevoucherbtn', 'local_payid'), ['class' => 'btn btn-outline-success w-100']);

        // Corporate Bulk Seat Purchase form (auto-generates vouchers on payment).
        echo html_writer::tag('hr', '');
        echo html_writer::tag('h6', get_string('corporatebulktitle', 'local_payid'), ['class' => 'mb-2']);
        echo html_writer::start_tag('form', ['method' => 'post', 'action' => (new moodle_url('/local/payid/cart.php'))->out(false)]);
        echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'buyseats']);
        echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'productid', 'value' => $product->id]);
        echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
        echo html_writer::div('<label class="form-label small mb-1">' . get_string('seatcount', 'local_payid') . '</label><input type="number" name="seats" min="2" max="500" value="5" class="form-control form-control-sm" required>', 'mb-2');
        echo html_writer::div('<input type="text" name="buyer_company" class="form-control form-control-sm" placeholder="' . s(get_string('buyercompanyplaceholder', 'local_payid')) . '">', 'mb-2');
        echo html_writer::div('<input type="text" name="buyer_npwp" class="form-control form-control-sm" placeholder="' . s(get_string('buyernpwpplaceholder', 'local_payid')) . '">', 'mb-2');
        echo html_writer::div('<input type="text" name="coupon" class="form-control form-control-sm text-uppercase" placeholder="' . s(get_string('couponplaceholder', 'local_payid')) . '">', 'mb-2');
        echo html_writer::tag('button', get_string('buybulkseats', 'local_payid'), ['type' => 'submit', 'class' => 'btn btn-dark btn-sm w-100']);
        echo html_writer::end_tag('form');
    }
} else {
    if ($purchasemode === 'both' && $hassub) {
        echo html_writer::div(
            html_writer::div(get_string('subscriptionoption', 'local_payid') . ': <strong>' . $subpriceformatted . ' ' . $subintervallabel . '</strong>', 'small mb-1') .
            html_writer::div(get_string('onetimeoption', 'local_payid') . ': <strong>' . $priceformatted . '</strong>', 'small'),
            'border rounded p-2 mb-3 bg-light'
        );
    }
    echo html_writer::link(new moodle_url(get_login_url()), get_string('logintobuy', 'local_payid'), ['class' => 'btn btn-primary w-100']);
}

echo html_writer::end_div();
echo html_writer::end_div();
echo html_writer::end_div();

echo html_writer::end_div();

echo $OUTPUT->footer();
