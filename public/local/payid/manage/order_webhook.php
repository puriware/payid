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
 * Admin Webhook & Gateway Transaction Inspector for a specific order.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use local_payid\catalog_manager;
use local_payid\order_manager;

require_login();
$context = context_system::instance();
require_capability('local/payid:viewreports', $context);

$orderid = required_param('orderid', PARAM_INT);
$order = order_manager::get_order($orderid);
if (!$order) {
    throw new moodle_exception('ordernotfound', 'local_payid');
}

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/manage/order_webhook.php', ['orderid' => $orderid]));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('webhooklogs', 'local_payid') . ' - ' . $order->order_number);
$PAGE->set_heading(get_string('webhooklogs', 'local_payid') . ': ' . $order->order_number);

echo $OUTPUT->header();
echo catalog_manager::render_admin_tabs('orders');

echo html_writer::div(
    html_writer::link(new moodle_url('/local/payid/manage/orders.php'), '&larr; ' . get_string('manageorders', 'local_payid'), ['class' => 'btn btn-outline-secondary btn-sm']),
    'mb-3'
);

$gateways = ['midtrans', 'xendit', 'payidduitku', 'tripay', 'doku'];
$dbman = $DB->get_manager();
$found = 0;

foreach ($gateways as $gw) {
    $table = 'paygw_' . $gw;
    if (!$dbman->table_exists($table)) {
        continue;
    }
    $txs = $DB->get_records($table, ['component' => 'local_payid', 'paymentarea' => 'order', 'itemid' => $orderid], 'id DESC');
    foreach ($txs as $tx) {
        $found++;
        echo html_writer::start_div('card mb-3 shadow-sm');
        echo html_writer::div(
            '<strong>' . strtoupper($gw) . '</strong> &mdash; Status: <span class="badge bg-info text-dark">' . s($tx->status) . '</span> &mdash; ' . userdate($tx->timemodified),
            'card-header'
        );
        echo html_writer::start_div('card-body');
        $pretty = $tx->raw_notification
            ? json_encode(json_decode($tx->raw_notification, true) ?: $tx->raw_notification, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
            : get_string('nowebhookpayload', 'local_payid');
        echo html_writer::tag('pre', s($pretty), ['class' => 'bg-light p-3 border rounded mb-0 small', 'style' => 'max-height:400px;overflow:auto;']);
        echo html_writer::end_div();
        echo html_writer::end_div();
    }
}

if ($found === 0) {
    echo $OUTPUT->notification(get_string('nowebhookpayload', 'local_payid'), 'info');
}

echo $OUTPUT->footer();
