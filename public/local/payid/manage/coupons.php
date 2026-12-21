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
 * Admin Discount Coupons List.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use local_payid\catalog_manager;

require_login();
$context = context_system::instance();
require_capability('local/payid:managecoupons', $context);

$deleteid = optional_param('delete', 0, PARAM_INT);
if ($deleteid > 0 && confirm_sesskey()) {
    $DB->delete_records('local_payid_coupons', ['id' => $deleteid]);
    redirect(new moodle_url('/local/payid/manage/coupons.php'), get_string('coupondeleted', 'local_payid'));
}

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/manage/coupons.php'));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('managecoupons', 'local_payid'));
$PAGE->set_heading(get_string('managecoupons', 'local_payid'));

echo $OUTPUT->header();

echo catalog_manager::render_admin_tabs('coupons');

echo html_writer::div(
    html_writer::link(new moodle_url('/local/payid/manage/coupon_edit.php'), '+ ' . get_string('addcoupon', 'local_payid'), ['class' => 'btn btn-success btn-sm']),
    'mb-3'
);

$coupons = $DB->get_records('local_payid_coupons', null, 'id DESC');
if (empty($coupons)) {
    echo $OUTPUT->notification(get_string('nocoupons', 'local_payid'), 'info');
} else {
    $table = new html_table();
    $table->attributes['class'] = 'table table-striped align-middle';
    $table->head = [
        get_string('couponcode', 'local_payid'),
        get_string('discount', 'local_payid'),
        get_string('usage', 'local_payid'),
        get_string('validuntil', 'local_payid'),
        get_string('status'),
        get_string('actions'),
    ];
    foreach ($coupons as $c) {
        $disc = $c->discount_type === 'percent'
            ? rtrim(rtrim(number_format((float)$c->discount_value, 2), '0'), '.') . '%'
            : catalog_manager::format_idr((float)$c->discount_value);
        $usage = $c->used_count . ' / ' . ($c->max_uses > 0 ? $c->max_uses : '∞');
        $editurl = new moodle_url('/local/payid/manage/coupon_edit.php', ['id' => $c->id]);
        $delurl = new moodle_url('/local/payid/manage/coupons.php', ['delete' => $c->id, 'sesskey' => sesskey()]);
        $table->data[] = [
            html_writer::tag('code', s($c->code)),
            $disc,
            $usage,
            $c->valid_until ? userdate($c->valid_until) : '-',
            $c->enabled ? html_writer::span(get_string('enabled', 'local_payid'), 'badge bg-success') : html_writer::span(get_string('disabled'), 'badge bg-secondary'),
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
