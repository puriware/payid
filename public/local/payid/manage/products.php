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
 * Admin Product & Course Package Management List.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use local_payid\catalog_manager;

require_login();
$context = context_system::instance();
require_capability('local/payid:manageproducts', $context);

$deleteid = optional_param('delete', 0, PARAM_INT);
if ($deleteid > 0 && confirm_sesskey()) {
    catalog_manager::delete_product($deleteid);
    redirect(new moodle_url('/local/payid/manage/products.php'), get_string('productdeleted', 'local_payid'));
}

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/manage/products.php'));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('manageproducts', 'local_payid'));
$PAGE->set_heading(get_string('manageproducts', 'local_payid'));

echo $OUTPUT->header();

echo catalog_manager::render_admin_tabs('products');

echo html_writer::div(
    html_writer::link(new moodle_url('/local/payid/manage/product_edit.php'), '+ ' . get_string('addproduct', 'local_payid'), ['class' => 'btn btn-success btn-sm']),
    'mb-3'
);

$products = $DB->get_records('local_payid_products', null, 'sortorder ASC, id DESC');
if (empty($products)) {
    echo $OUTPUT->notification(get_string('noproducts', 'local_payid'), 'info');
} else {
    $table = new html_table();
    $table->attributes['class'] = 'table table-striped align-middle';
    $table->head = [
        get_string('productcode', 'local_payid'),
        get_string('productname', 'local_payid'),
        get_string('type', 'local_payid'),
        get_string('courses'),
        get_string('price', 'local_payid'),
        get_string('accessduration', 'local_payid'),
        get_string('status'),
        get_string('actions'),
    ];
    foreach ($products as $p) {
        $courses = catalog_manager::get_product_courses((int)$p->id);
        $editurl = new moodle_url('/local/payid/manage/product_edit.php', ['id' => $p->id]);
        $delurl = new moodle_url('/local/payid/manage/products.php', ['delete' => $p->id, 'sesskey' => sesskey()]);
        $mode = (string)($p->purchase_mode ?? 'one_time');
        $pricecell = catalog_manager::format_idr((float)$p->price, $p->currency);
        if ($mode === 'subscription') {
            $sublbl = \local_payid\subscription_manager::format_interval((int)($p->sub_interval_count ?? 1), (string)($p->sub_interval ?? 'month'));
            $pricecell = '<span class="badge bg-primary-subtle text-primary border">' .
                catalog_manager::format_idr((float)($p->sub_price ?? 0), $p->currency) . ' ' . s($sublbl) . '</span>';
        } else if ($mode === 'both') {
            $sublbl = \local_payid\subscription_manager::format_interval((int)($p->sub_interval_count ?? 1), (string)($p->sub_interval ?? 'month'));
            $pricecell .= '<br><small class="text-primary">' .
                catalog_manager::format_idr((float)($p->sub_price ?? 0), $p->currency) . ' ' . s($sublbl) . '</small>';
        }
        $table->data[] = [
            s($p->code),
            format_string($p->name),
            get_string('type_' . $p->type, 'local_payid'),
            count($courses),
            $pricecell,
            $mode === 'subscription'
                ? get_string('purchasemode_subscription', 'local_payid')
                : catalog_manager::format_duration((int)$p->duration_value, (string)$p->duration_unit),
            get_string('prodstatus_' . $p->status, 'local_payid'),
            html_writer::link($editurl, get_string('edit'), ['class' => 'btn btn-outline-primary btn-sm me-1']) .
            html_writer::link($delurl, get_string('delete'), [
                'class' => 'btn btn-outline-danger btn-sm',
                'onclick' => 'return confirm(' . json_encode(get_string('confirmdelete', 'local_payid')) . ');',
            ]),
        ];
    }
    echo html_writer::table($table);
}

echo $OUTPUT->footer();
