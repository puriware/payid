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
 * Student Voucher Redemption Page (Enrol with Voucher).
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_payid\voucher_manager;

require_login();
if (isguestuser()) {
    redirect(new moodle_url(get_login_url()));
}

$code = optional_param('code', '', PARAM_ALPHANUMEXT);
$courseid = optional_param('courseid', 0, PARAM_INT);

$context = context_system::instance();
require_capability('local/payid:purchase', $context);
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/redeem.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('redeemvoucher', 'local_payid'));
$PAGE->set_heading(get_string('redeemvoucher', 'local_payid'));
$PAGE->navbar->add(get_string('catalog', 'local_payid'), new moodle_url('/local/payid/index.php'));
$PAGE->navbar->add(get_string('redeemvoucher', 'local_payid'));

$result = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $code !== '' && confirm_sesskey()) {
    try {
        $result = voucher_manager::redeem_voucher($code, (int)$USER->id, $courseid > 0 ? $courseid : null);
    } catch (\moodle_exception $e) {
        $error = $e->getMessage();
    }
}

echo $OUTPUT->header();

echo html_writer::start_div('row justify-content-center');
echo html_writer::start_div('col-md-8 col-lg-6');

if ($error !== null) {
    echo $OUTPUT->notification($error, 'error');
}

if ($result !== null) {
    echo html_writer::start_div('card border-success shadow-sm mb-4');
    echo html_writer::start_div('card-body');
    echo html_writer::tag('h4', get_string('voucher_redeemed_title', 'local_payid'), ['class' => 'text-success card-title']);
    echo html_writer::tag('p', get_string('voucher_redeemed_desc', 'local_payid', s($result['voucher']->code)));
    echo html_writer::start_tag('ul', ['class' => 'list-group mb-3']);
    foreach ($result['courses'] as $c) {
        $expiry = !empty($c->timeend) ? userdate($c->timeend) : get_string('duration_lifetime', 'local_payid');
        $link = html_writer::link(new moodle_url('/course/view.php', ['id' => $c->id]), format_string($c->fullname), ['class' => 'fw-bold']);
        echo html_writer::tag('li', $link . html_writer::div(get_string('validuntil', 'local_payid') . ': ' . $expiry, 'small text-muted'), ['class' => 'list-group-item']);
    }
    echo html_writer::end_tag('ul');
    echo html_writer::link(new moodle_url('/my/courses.php'), get_string('gotomycourses', 'local_payid'), ['class' => 'btn btn-success']);
    echo html_writer::end_div();
    echo html_writer::end_div();
}

echo html_writer::start_div('card shadow-sm');
echo html_writer::start_div('card-body');
echo html_writer::tag('h5', get_string('entervouchercode', 'local_payid'), ['class' => 'card-title']);
echo html_writer::tag('p', get_string('redeemvoucher_help', 'local_payid'), ['class' => 'text-muted small']);

echo html_writer::start_tag('form', ['method' => 'post', 'action' => $PAGE->url->out_omit_querystring()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::start_div('mb-3');
echo html_writer::empty_tag('input', [
    'type' => 'text',
    'name' => 'code',
    'value' => $error ? $code : '',
    'class' => 'form-control form-control-lg text-uppercase',
    'placeholder' => 'VCH-XXXX-XXXX',
    'required' => 'required',
]);
echo html_writer::end_div();
echo html_writer::tag('button', get_string('redeemvoucher', 'local_payid'), ['type' => 'submit', 'class' => 'btn btn-success w-100']);
echo html_writer::end_tag('form');

echo html_writer::end_div();
echo html_writer::end_div();

echo html_writer::end_div();
echo html_writer::end_div();

echo $OUTPUT->footer();
