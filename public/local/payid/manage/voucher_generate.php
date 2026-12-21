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
 * Admin Bulk/Single Voucher Generator Page.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use local_payid\form\voucher_generate_form;
use local_payid\voucher_manager;

require_login();
$context = context_system::instance();
require_capability('local/payid:managevouchers', $context);

$returnurl = new moodle_url('/local/payid/manage/vouchers.php');

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/manage/voucher_generate.php'));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('generatevouchers', 'local_payid'));
$PAGE->set_heading(get_string('generatevouchers', 'local_payid'));

$mform = new voucher_generate_form();

if ($mform->is_cancelled()) {
    redirect($returnurl);
} else if ($data = $mform->get_data()) {
    $res = voucher_manager::generate_batch((array)$data);
    redirect(
        new moodle_url('/local/payid/manage/vouchers.php', ['batch' => $res['batch_id']]),
        get_string('vouchersgenerated', 'local_payid', (object)['count' => count($res['codes']), 'batch' => $res['batch_id']]),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

echo $OUTPUT->header();
$mform->display();
echo $OUTPUT->footer();
