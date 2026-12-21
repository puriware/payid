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
 * Student Order History ("Pesanan Saya").
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_payid\catalog_manager;
use local_payid\order_manager;

require_login();
if (isguestuser()) {
    redirect(new moodle_url(get_login_url()));
}

$cancelid = optional_param('cancel', 0, PARAM_INT);
if ($cancelid > 0 && confirm_sesskey()) {
    $target = $DB->get_record('local_payid_orders', ['id' => $cancelid, 'userid' => $USER->id]);
    if ($target && $target->status === 'pending') {
        order_manager::update_status($cancelid, 'cancelled');
        redirect(new moodle_url('/local/payid/orders.php'), get_string('ordercancelled', 'local_payid'), null, \core\output\notification::NOTIFY_INFO);
    }
}

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/orders.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('myorders', 'local_payid'));
$PAGE->set_heading(get_string('myorders', 'local_payid'));
$PAGE->navbar->add(get_string('catalog', 'local_payid'), new moodle_url('/local/payid/index.php'));
$PAGE->navbar->add(get_string('myorders', 'local_payid'));

echo $OUTPUT->header();

$orders = $DB->get_records('local_payid_orders', ['userid' => $USER->id], 'timecreated DESC');

if (empty($orders)) {
    echo $OUTPUT->notification(get_string('noorders', 'local_payid'), 'info');
    echo html_writer::link(new moodle_url('/local/payid/index.php'), get_string('browsecatalog', 'local_payid'), ['class' => 'btn btn-primary']);
} else {
    $table = new html_table();
    $table->attributes['class'] = 'table table-striped align-middle';
    $table->head = [
        get_string('ordernumber', 'local_payid'),
        get_string('date'),
        get_string('total', 'local_payid'),
        get_string('gateway', 'local_payid'),
        get_string('status'),
        get_string('actions'),
    ];

    foreach ($orders as $order) {
        $badgeclass = match ($order->status) {
            'paid' => 'bg-success',
            'pending', 'waiting_payment' => 'bg-warning text-dark',
            'refunded' => 'bg-info text-dark',
            default => 'bg-secondary',
        };
        $actions = html_writer::link(
            new moodle_url('/local/payid/invoice.php', ['id' => $order->id]),
            get_string('viewinvoice', 'local_payid'),
            ['class' => 'btn btn-outline-secondary btn-sm me-1']
        );
        if (in_array($order->status, ['pending', 'waiting_payment'], true)) {
            $actions .= html_writer::link(
                new moodle_url('/local/payid/checkout.php', ['orderid' => $order->id]),
                get_string('paynow', 'local_payid'),
                ['class' => 'btn btn-primary btn-sm me-1']
            );
        }
        if ($order->status === 'pending') {
            $actions .= html_writer::link(
                new moodle_url('/local/payid/orders.php', ['cancel' => $order->id, 'sesskey' => sesskey()]),
                get_string('cancel'),
                [
                    'class' => 'btn btn-outline-danger btn-sm',
                    'onclick' => 'return confirm(' . json_encode(get_string('confirmcancelorder', 'local_payid')) . ');',
                ]
            );
        }

        $table->data[] = [
            html_writer::tag('strong', s($order->order_number)),
            userdate($order->timecreated),
            catalog_manager::format_idr((float)$order->total_amount, $order->currency),
            s($order->gateway ?: '-'),
            html_writer::span(get_string('status_' . $order->status, 'local_payid'), 'badge ' . $badgeclass),
            $actions,
        ];
    }

    echo html_writer::table($table);
}

echo $OUTPUT->footer();
