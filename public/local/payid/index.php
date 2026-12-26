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
 * PayID Commerce Storefront Catalog (Single Courses & Course Packages).
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_payid\affiliate_manager;
use local_payid\cart_manager;
use local_payid\catalog_manager;
use local_payid\subscription_manager;

affiliate_manager::capture_referral_from_request();

$type = optional_param('type', '', PARAM_ALPHA);
$search = optional_param('q', '', PARAM_TEXT);
$categoryid = optional_param('cat', 0, PARAM_INT);
$sort = optional_param('sort', 'default', PARAM_ALPHAEXT);
$page = optional_param('page', 0, PARAM_INT);
$perpage = 12;

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/index.php', array_filter([
    'type' => $type,
    'q' => $search,
    'cat' => $categoryid ?: null,
    'sort' => ($sort !== 'default') ? $sort : null,
])));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('catalog', 'local_payid'));
$PAGE->set_heading(get_string('catalog', 'local_payid'));

echo $OUTPUT->header();

$cartcount = (isloggedin() && !isguestuser()) ? cart_manager::get_cart_count((int)$USER->id) : 0;

// Top navigation bar for storefront.
echo html_writer::start_div('d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 p-3 bg-light border rounded');
echo html_writer::start_tag('form', ['method' => 'get', 'action' => $PAGE->url->out_omit_querystring(), 'class' => 'd-flex gap-2 flex-wrap']);
echo html_writer::empty_tag('input', [
    'type' => 'text',
    'name' => 'q',
    'value' => $search,
    'class' => 'form-control form-control-sm',
    'style' => 'min-width: 220px;',
    'placeholder' => get_string('searchplaceholder', 'local_payid'),
]);
$typeoptions = [
    '' => get_string('filter_all', 'local_payid'),
    'single' => get_string('type_single', 'local_payid'),
    'bundle' => get_string('type_bundle', 'local_payid'),
];
echo html_writer::select($typeoptions, 'type', $type, false, ['class' => 'form-select form-select-sm', 'style' => 'width:auto;']);
$catoptions = [0 => get_string('allcategories', 'local_payid')] + \core_course_category::make_categories_list();
echo html_writer::select($catoptions, 'cat', $categoryid, false, ['class' => 'form-select form-select-sm', 'style' => 'width:auto;max-width:190px;']);
$sortoptions = [
    'default' => get_string('sort_default', 'local_payid'),
    'newest' => get_string('sort_newest', 'local_payid'),
    'price_asc' => get_string('sort_price_asc', 'local_payid'),
    'price_desc' => get_string('sort_price_desc', 'local_payid'),
];
echo html_writer::select($sortoptions, 'sort', $sort, false, ['class' => 'form-select form-select-sm', 'style' => 'width:auto;']);
echo html_writer::tag('button', get_string('search'), ['type' => 'submit', 'class' => 'btn btn-primary btn-sm']);
echo html_writer::end_tag('form');

echo html_writer::start_div('d-flex gap-2 flex-wrap');
if (isloggedin() && !isguestuser()) {
    echo html_writer::link(
        new moodle_url('/local/payid/redeem.php'),
        get_string('redeemvoucher', 'local_payid'),
        ['class' => 'btn btn-outline-success btn-sm']
    );
    echo html_writer::link(
        new moodle_url('/local/payid/orders.php'),
        get_string('myorders', 'local_payid'),
        ['class' => 'btn btn-outline-secondary btn-sm']
    );
    if ($DB->record_exists('local_payid_affiliates', ['userid' => $USER->id, 'enabled' => 1])) {
        echo html_writer::link(
            new moodle_url('/local/payid/affiliate.php'),
            get_string('affiliateportal', 'local_payid'),
            ['class' => 'btn btn-outline-info btn-sm']
        );
    }
    echo html_writer::link(
        new moodle_url('/local/payid/cart.php'),
        get_string('cart', 'local_payid') . ' (' . $cartcount . ')',
        ['class' => 'btn btn-primary btn-sm']
    );
}
if (has_capability('local/payid:manageproducts', $context)) {
    echo html_writer::link(
        new moodle_url('/local/payid/manage/dashboard.php'),
        get_string('admindashboard', 'local_payid'),
        ['class' => 'btn btn-dark btn-sm']
    );
}
echo html_writer::end_div();
echo html_writer::end_div();

$totalproducts = catalog_manager::count_active_products($type ?: null, $search, $categoryid);
$products = catalog_manager::get_active_products($type ?: null, $search, $categoryid, $sort, $page * $perpage, $perpage);

if (empty($products)) {
    echo $OUTPUT->notification(get_string('noproducts', 'local_payid'), 'info');
} else {
    echo html_writer::start_div('row g-4');
    foreach ($products as $product) {
        $soldout = catalog_manager::is_sold_out($product);
        $owned = (isloggedin() && !isguestuser()) && catalog_manager::user_owns_product((int)$USER->id, $product);
        $purchasemode = (string)($product->purchase_mode ?? 'one_time');
        $hassub = ($purchasemode !== 'one_time' && !empty($product->linked_planid) && (float)($product->sub_price ?? 0) > 0);
        $subonly = ($purchasemode === 'subscription' && $hassub);
        $durationlabel = catalog_manager::format_duration((int)$product->duration_value, (string)$product->duration_unit);
        $priceformatted = catalog_manager::format_idr((float)$product->price, $product->currency);
        $coursecount = count($product->courses);
        $detailurl = (new moodle_url('/local/payid/product.php', ['id' => $product->id]))->out(false);

        $savingsbadge = '';
        $compareformatted = '';
        $subbadge = '';
        $showaddtocart = true;
        $buynowurl = (new moodle_url('/local/payid/cart.php', ['action' => 'buynow', 'productid' => $product->id, 'sesskey' => sesskey()]))->out(false);
        $buynowlabel = get_string('buynow', 'local_payid');

        if ($hassub) {
            // Prioritize subscription mode on catalog cards for both 'subscription' and 'both' (hybrid) products.
            $subintervallabel = subscription_manager::format_interval((int)($product->sub_interval_count ?? 1), (string)($product->sub_interval ?? 'month'));
            $priceformatted = catalog_manager::format_idr((float)$product->sub_price, $product->currency) . ' ' . $subintervallabel;
            $buynowurl = (new moodle_url('/local/payid/product.php', ['id' => $product->id, 'action' => 'subscribe_product', 'sesskey' => sesskey()]))->out(false);
            $buynowlabel = get_string('subscribenow', 'local_payid');
            if ($subonly) {
                $durationlabel = get_string('purchasemode_subscription', 'local_payid');
                $showaddtocart = false;
            } else {
                // Hybrid ('both'): show one-time alternative price as secondary badge while keeping Add to Cart available.
                $subbadge = get_string(
                    'onetimeavailablebadge',
                    'local_payid',
                    catalog_manager::format_idr((float)$product->price, $product->currency)
                );
                $showaddtocart = true;
            }
        } else {
            if (!empty($product->compare_price) && (float)$product->compare_price > (float)$product->price && (float)$product->compare_price > 0) {
                $compareformatted = catalog_manager::format_idr((float)$product->compare_price, $product->currency);
                $pct = (int)round(((float)$product->compare_price - (float)$product->price) / (float)$product->compare_price * 100);
                if ($pct > 0) {
                    $savingsbadge = get_string('savepercent', 'local_payid', $pct);
                }
            }
        }

        $courselist = [];
        $morecourseslabel = '';
        $shown = 0;
        foreach ($product->courses as $c) {
            if ($shown >= 4) {
                $morecourseslabel = '+' . ($coursecount - $shown) . ' ' . get_string('morecourses', 'local_payid');
                break;
            }
            $courselist[] = ['fullname' => format_string($c->fullname)];
            $shown++;
        }

        $firstcourse = reset($product->courses);
        $openurl = (count($product->courses) === 1 && $firstcourse)
            ? (new moodle_url('/course/view.php', ['id' => $firstcourse->id]))->out(false)
            : (new moodle_url('/my/courses.php'))->out(false);

        $cardctx = [
            'cardextra' => ($product->type === 'bundle') ? 'payid-card-bundle' : 'payid-card-single',
            'imgurl' => catalog_manager::get_product_image_url((int)$product->id, $product->courses),
            'name' => format_string($product->name),
            'detailurl' => $detailurl,
            'typebadgeclass' => ($product->type === 'bundle') ? 'bg-info text-dark' : 'bg-secondary',
            'typebadgelabel' => ($product->type === 'bundle')
                ? get_string('type_bundle', 'local_payid') . " ({$coursecount} " . get_string('courses') . ")"
                : get_string('type_single', 'local_payid'),
            'durationlabel' => $durationlabel,
            'savingsbadge' => $savingsbadge,
            'owned' => $owned,
            'ownedlabel' => get_string('alreadyowned', 'local_payid'),
            'summary' => ($locdesc = catalog_manager::get_localized_description($product)) !== ''
                ? shorten_text(strip_tags(format_text($locdesc, $product->descriptionformat)), 140)
                : '',
            'hascourses' => !empty($courselist),
            'courses' => $courselist,
            'morecourseslabel' => $morecourseslabel,
            'priceformatted' => $priceformatted,
            'comparepriceformatted' => $compareformatted,
            'subbadge' => $subbadge,
            'showaddtocart' => $showaddtocart,
            'openurl' => $openurl,
            'opencourselabel' => get_string('opencourse', 'local_payid'),
            'soldout' => $soldout,
            'soldoutlabel' => get_string('soldout', 'local_payid'),
            'canbuy' => (isloggedin() && !isguestuser()),
            'buynowurl' => $buynowurl,
            'buynowlabel' => $buynowlabel,
            'addurl' => (new moodle_url('/local/payid/cart.php', ['action' => 'add', 'productid' => $product->id, 'sesskey' => sesskey()]))->out(false),
            'addtocartlabel' => get_string('addtocart', 'local_payid'),
            'cartshortlabel' => get_string('cartshort', 'local_payid'),
            'loginurl' => (new moodle_url(get_login_url()))->out(false),
            'logintobuylabel' => get_string('logintobuy', 'local_payid'),
            'viewdetailslabel' => get_string('viewdetails', 'local_payid'),
        ];

        echo $OUTPUT->render_from_template('local_payid/product_card', $cardctx);
    }
    echo html_writer::end_div();
    echo html_writer::div($OUTPUT->paging_bar($totalproducts, $page, $perpage, $PAGE->url), 'mt-4');
}

echo $OUTPUT->footer();
