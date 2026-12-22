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

echo html_writer::start_div('row justify-content-center py-3');
echo html_writer::start_div('col-md-8 col-lg-5');

if ($error !== null) {
    echo $OUTPUT->notification($error, 'error');
}

if ($result !== null) {
    echo '<div class="card border-0 shadow-sm rounded-4 mb-4 payid-surface-card" style="border-top:4px solid #A7D654 !important;">';
    echo '<div class="card-body p-4">';
    echo '<div class="d-flex align-items-center gap-2 mb-2 text-success">'
        . '<i class="fa fa-check-circle fs-4" aria-hidden="true"></i>'
        . '<h4 class="mb-0 fw-bold">' . get_string('voucher_redeemed_title', 'local_payid') . '</h4></div>';
    echo '<p class="text-muted small mb-3">' . get_string('voucher_redeemed_desc', 'local_payid', s($result['voucher']->code)) . '</p>';
    echo html_writer::start_tag('ul', ['class' => 'list-group list-group-flush border rounded-3 mb-3']);
    foreach ($result['courses'] as $c) {
        $expiry = !empty($c->timeend) ? userdate($c->timeend) : get_string('duration_lifetime', 'local_payid');
        $link = html_writer::link(new moodle_url('/course/view.php', ['id' => $c->id]), format_string($c->fullname), ['class' => 'fw-bold text-decoration-none']);
        echo html_writer::tag('li', $link . html_writer::div(get_string('validuntil', 'local_payid') . ': ' . $expiry, 'small text-muted'), ['class' => 'list-group-item py-3']);
    }
    echo html_writer::end_tag('ul');
    echo html_writer::link(new moodle_url('/my/courses.php'), get_string('gotomycourses', 'local_payid'), ['class' => 'btn btn-primary rounded-pill w-100 fw-bold']);
    echo '</div></div>';
}

echo '<div class="card border-0 shadow-sm rounded-4 payid-surface-card">';
echo '<div class="card-body p-4 p-md-5 text-center">';
echo '<div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" '
    . 'style="width:58px;height:58px;background:rgba(19,194,194,0.14);color:#13C2C2;font-size:1.5rem;">'
    . '<i class="fa fa-ticket" aria-hidden="true"></i></div>';
echo '<h4 class="fw-bold mb-2">' . get_string('entervouchercode', 'local_payid') . '</h4>';
echo '<p class="text-muted small mb-4">' . get_string('redeemvoucher_help', 'local_payid') . '</p>';

echo html_writer::start_tag('form', ['method' => 'post', 'action' => $PAGE->url->out_omit_querystring()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::start_div('mb-3');
echo html_writer::empty_tag('input', [
    'type' => 'text',
    'name' => 'code',
    'value' => $error ? $code : '',
    'class' => 'form-control form-control-lg text-uppercase text-center fw-bold rounded-3',
    'style' => 'letter-spacing:0.12em;',
    'placeholder' => 'VCH-XXXX-XXXX',
    'required' => 'required',
]);
echo html_writer::end_div();
echo html_writer::tag('button', get_string('redeemvoucher', 'local_payid'), [
    'type' => 'submit',
    'class' => 'btn btn-primary btn-lg rounded-pill w-100 fw-bold',
]);
echo html_writer::end_tag('form');

echo '</div></div>';

echo html_writer::end_div();
echo html_writer::end_div();

echo $OUTPUT->footer();
