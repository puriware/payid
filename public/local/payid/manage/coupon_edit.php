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
 * Create / Edit Discount Coupon.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use local_payid\form\coupon_form;

require_login();
$context = context_system::instance();
require_capability('local/payid:managecoupons', $context);

$id = optional_param('id', 0, PARAM_INT);
$returnurl = new moodle_url('/local/payid/manage/coupons.php');

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/manage/coupon_edit.php', ['id' => $id]));
$PAGE->set_pagelayout('admin');
$PAGE->set_title($id ? get_string('editcoupon', 'local_payid') : get_string('addcoupon', 'local_payid'));
$PAGE->set_heading($PAGE->title);

$mform = new coupon_form();

if ($mform->is_cancelled()) {
    redirect($returnurl);
} else if ($data = $mform->get_data()) {
    $now = time();
    $record = (object)[
        'code' => strtoupper(trim($data->code)),
        'discount_type' => $data->discount_type,
        'discount_value' => (float)$data->discount_value,
        'min_purchase' => (float)$data->min_purchase,
        'max_discount' => (float)$data->max_discount,
        'max_uses' => max(0, (int)$data->max_uses),
        'max_uses_per_user' => max(0, (int)$data->max_uses_per_user),
        'productid' => (int)$data->productid,
        'valid_from' => (int)$data->valid_from,
        'valid_until' => (int)$data->valid_until,
        'enabled' => (int)$data->enabled,
        'timemodified' => $now,
    ];
    if (!empty($data->id)) {
        $record->id = (int)$data->id;
        $DB->update_record('local_payid_coupons', $record);
    } else {
        $record->used_count = 0;
        $record->timecreated = $now;
        $DB->insert_record('local_payid_coupons', $record);
    }
    redirect($returnurl, get_string('couponsaved', 'local_payid'), null, \core\output\notification::NOTIFY_SUCCESS);
}

if ($id > 0) {
    $coupon = $DB->get_record('local_payid_coupons', ['id' => $id], '*', MUST_EXIST);
    $mform->set_data($coupon);
}

echo $OUTPUT->header();
$mform->display();
echo $OUTPUT->footer();
