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

// My Active Course Access & Expiry Panel (enrol_payid courses).
$enrolsql = "SELECT ue.id, ue.status, ue.timestart, ue.timeend, c.id AS courseid, c.fullname
               FROM {user_enrolments} ue
               JOIN {enrol} e ON e.id = ue.enrolid
               JOIN {course} c ON c.id = e.courseid
              WHERE e.enrol = 'payid' AND ue.userid = :userid
           ORDER BY ue.timeend ASC, c.fullname ASC";
$myenrols = $DB->get_records_sql($enrolsql, ['userid' => $USER->id]);
if (!empty($myenrols)) {
    $now = time();
    $windowsecs = max(0, (int)get_config('local_payid', 'renewalwindowdays')) * DAYSECS;
    echo '<div class="card border-0 shadow-sm rounded-4 mb-4 payid-surface-card">';
    echo '<div class="card-body p-4">';
    echo '<h5 class="fw-bold mb-3 d-flex align-items-center gap-2">'
        . '<i class="fa fa-graduation-cap text-primary" aria-hidden="true"></i>'
        . get_string('myactiveaccess', 'local_payid') . '</h5>';
    echo '<div class="table-responsive">';
    $atable = new html_table();
    $atable->attributes['class'] = 'table table-hover align-middle mb-0';
    $atable->head = [
        get_string('course'),
        get_string('validuntil', 'local_payid'),
        get_string('status'),
        get_string('actions'),
    ];
    foreach ($myenrols as $en) {
        $isexpired = ((int)$en->status !== ENROL_USER_ACTIVE) || ((int)$en->timeend > 0 && (int)$en->timeend <= $now);
        $expiringsoon = !$isexpired && (int)$en->timeend > 0 && ((int)$en->timeend - $now) <= $windowsecs;
        $expirytext = ((int)$en->timeend === 0)
            ? get_string('duration_lifetime', 'local_payid')
            : userdate($en->timeend);
        if ($isexpired) {
            $statusbadge = html_writer::span(get_string('status_expired', 'local_payid'), 'badge rounded-pill bg-danger');
        } else if ($expiringsoon) {
            $daysleft = max(1, (int)ceil(((int)$en->timeend - $now) / DAYSECS));
            $statusbadge = html_writer::span(get_string('expiringindays', 'local_payid', $daysleft), 'badge rounded-pill bg-warning text-dark');
        } else {
            $statusbadge = html_writer::span(get_string('prodstatus_active', 'local_payid'), 'badge rounded-pill bg-success');
        }

        $acthtml = html_writer::link(new moodle_url('/course/view.php', ['id' => $en->courseid]), get_string('opencourse', 'local_payid'), ['class' => 'btn btn-outline-primary btn-sm rounded-pill px-3 me-1']);
        if ($isexpired || $expiringsoon) {
            $prods = catalog_manager::get_active_products_for_course((int)$en->courseid);
            if (!empty($prods)) {
                $firstp = reset($prods);
                $renewurl = new moodle_url('/local/payid/cart.php', ['action' => 'buynow', 'productid' => $firstp->id, 'sesskey' => sesskey()]);
                $acthtml .= html_writer::link($renewurl, get_string('renewnow', 'local_payid'), ['class' => 'btn btn-warning btn-sm rounded-pill px-3 fw-semibold']);
            }
        }
        $atable->data[] = [
            html_writer::tag('span', format_string($en->fullname), ['class' => 'fw-semibold']),
            html_writer::tag('span', $expirytext, ['class' => 'small text-muted']),
            $statusbadge,
            $acthtml,
        ];
    }
    echo html_writer::table($atable);
    echo '</div></div></div>';
}

echo '<div class="card border-0 shadow-sm rounded-4 payid-surface-card">';
echo '<div class="card-body p-4">';
echo '<h5 class="fw-bold mb-3 d-flex align-items-center gap-2">'
    . '<i class="fa fa-file-text-o text-primary" aria-hidden="true"></i>'
    . get_string('orderhistory', 'local_payid') . '</h5>';
$orders = $DB->get_records('local_payid_orders', ['userid' => $USER->id], 'timecreated DESC');

if (empty($orders)) {
    echo '<div class="text-center py-5">';
    echo '<div class="mb-3" style="font-size:2.5rem;color:#94a3b8;"><i class="fa fa-shopping-bag" aria-hidden="true"></i></div>';
    echo '<p class="text-muted mb-3">' . get_string('noorders', 'local_payid') . '</p>';
    echo html_writer::link(new moodle_url('/local/payid/index.php'), get_string('browsecatalog', 'local_payid'), ['class' => 'btn btn-primary rounded-pill px-4']);
    echo '</div>';
} else {
    echo '<div class="table-responsive">';
    $table = new html_table();
    $table->attributes['class'] = 'table table-hover align-middle mb-0';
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
            ['class' => 'btn btn-outline-secondary btn-sm rounded-pill px-3 me-1']
        );
        if (in_array($order->status, ['pending', 'waiting_payment'], true)) {
            $actions .= html_writer::link(
                new moodle_url('/local/payid/checkout.php', ['orderid' => $order->id]),
                get_string('paynow', 'local_payid'),
                ['class' => 'btn btn-primary btn-sm rounded-pill px-3 me-1']
            );
        }
        if ($order->status === 'pending') {
            $actions .= html_writer::link(
                new moodle_url('/local/payid/orders.php', ['cancel' => $order->id, 'sesskey' => sesskey()]),
                get_string('cancel'),
                [
                    'class' => 'btn btn-outline-danger btn-sm rounded-pill px-3',
                    'onclick' => 'return confirm(' . json_encode(get_string('confirmcancelorder', 'local_payid')) . ');',
                ]
            );
        }

        $table->data[] = [
            html_writer::tag('strong', s($order->order_number)),
            html_writer::tag('span', userdate($order->timecreated), ['class' => 'small text-muted']),
            html_writer::tag('strong', catalog_manager::format_idr((float)$order->total_amount, $order->currency)),
            html_writer::span(s($order->gateway ?: '-'), 'badge bg-light text-dark border rounded-pill'),
            html_writer::span(get_string('status_' . $order->status, 'local_payid'), 'badge rounded-pill ' . $badgeclass),
            $actions,
        ];
    }

    echo html_writer::table($table);
    echo '</div>';
}
echo '</div></div>';

echo $OUTPUT->footer();
