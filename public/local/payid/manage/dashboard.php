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
 * Admin Commerce Dashboard for local_payid.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use local_payid\catalog_manager;

require_login();
$context = context_system::instance();
require_capability('local/payid:viewreports', $context);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/manage/dashboard.php'));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('dashboard', 'local_payid'));
$PAGE->set_heading(get_string('dashboard', 'local_payid'));

echo $OUTPUT->header();

// Admin navigation tabs.
echo catalog_manager::render_admin_tabs('dashboard');

$totalrevenue = (float)$DB->get_field_sql("SELECT COALESCE(SUM(total_amount), 0) FROM {local_payid_orders} WHERE status = 'paid'");
$paidorders = $DB->count_records('local_payid_orders', ['status' => 'paid']);
$pendingorders = $DB->count_records_select('local_payid_orders', "status IN ('pending', 'waiting_payment')");
$activeproducts = $DB->count_records('local_payid_products', ['status' => 'active']);
$vouchersused = $DB->count_records('local_payid_voucher_uses');

$kpis = [
    [get_string('totalrevenue', 'local_payid'), catalog_manager::format_idr($totalrevenue), 'text-success'],
    [get_string('paidorders', 'local_payid'), (string)$paidorders, 'text-primary'],
    [get_string('pendingorders', 'local_payid'), (string)$pendingorders, 'text-warning'],
    [get_string('activeproducts', 'local_payid'), (string)$activeproducts, 'text-info'],
    [get_string('vouchersredeemed', 'local_payid'), (string)$vouchersused, 'text-dark'],
];

echo html_writer::start_div('row g-3 mb-4');
foreach ($kpis as [$label, $val, $cls]) {
    echo html_writer::start_div('col-6 col-md-4 col-lg');
    echo html_writer::div(
        html_writer::div(
            html_writer::div(s($label), 'small text-muted') .
            html_writer::div($val, 'fs-4 fw-bold ' . $cls),
            'card-body'
        ),
        'card h-100 shadow-sm'
    );
    echo html_writer::end_div();
}
echo html_writer::end_div();

// Revenue Analytics Charts (Native Moodle Chart.js API).
$months = [];
$monthlytotals = [];
for ($i = 5; $i >= 0; $i--) {
    $mstart = strtotime(date('Y-m-01 00:00:00', strtotime("-{$i} months")));
    $mend = strtotime('+1 month', $mstart);
    $months[] = date('M Y', $mstart);
    $monthlytotals[] = (float)$DB->get_field_sql(
        "SELECT COALESCE(SUM(total_amount), 0) FROM {local_payid_orders} WHERE status = 'paid' AND timepaid >= :s AND timepaid < :e",
        ['s' => $mstart, 'e' => $mend]
    );
}
$barchart = new \core\chart_bar();
$barchart->set_title(get_string('chart_monthlyrevenue', 'local_payid'));
$barchart->add_series(new \core\chart_series(get_string('totalrevenue', 'local_payid') . ' (IDR)', $monthlytotals));
$barchart->set_labels($months);

$gwrows = $DB->get_records_sql(
    "SELECT COALESCE(NULLIF(gateway, ''), 'manual') AS gw, SUM(total_amount) AS rev
       FROM {local_payid_orders}
      WHERE status = 'paid'
   GROUP BY COALESCE(NULLIF(gateway, ''), 'manual')"
);
$piechart = new \core\chart_pie();
$piechart->set_doughnut(true);
$piechart->set_title(get_string('chart_gatewaybreakdown', 'local_payid'));
if (!empty($gwrows)) {
    $gwlabels = array_map(fn($r) => strtoupper($r->gw), array_values($gwrows));
    $gwvals = array_map(fn($r) => (float)$r->rev, array_values($gwrows));
    $piechart->add_series(new \core\chart_series(get_string('totalrevenue', 'local_payid'), $gwvals));
    $piechart->set_labels($gwlabels);
}

echo html_writer::start_div('row g-4 mb-4');
echo html_writer::div(html_writer::div($OUTPUT->render($barchart), 'card-body'), 'col-lg-7 card shadow-sm border-0');
echo html_writer::div(html_writer::div(!empty($gwrows) ? $OUTPUT->render($piechart) : $OUTPUT->notification(get_string('noorders', 'local_payid'), 'info'), 'card-body'), 'col-lg-5 card shadow-sm border-0');
echo html_writer::end_div();

echo html_writer::tag('h4', get_string('recentorders', 'local_payid'), ['class' => 'mb-3']);
$recent = $DB->get_records('local_payid_orders', null, 'timecreated DESC', '*', 0, 10);
if (empty($recent)) {
    echo $OUTPUT->notification(get_string('noorders', 'local_payid'), 'info');
} else {
    $table = new html_table();
    $table->attributes['class'] = 'table table-striped table-sm';
    $table->head = [
        get_string('ordernumber', 'local_payid'),
        get_string('user'),
        get_string('total', 'local_payid'),
        get_string('gateway', 'local_payid'),
        get_string('status'),
        get_string('date'),
    ];
    foreach ($recent as $o) {
        $u = $DB->get_record('user', ['id' => $o->userid], 'id, firstname, lastname, email');
        $table->data[] = [
            html_writer::link(new moodle_url('/local/payid/invoice.php', ['id' => $o->id]), s($o->order_number)),
            $u ? fullname($u) : '#' . $o->userid,
            catalog_manager::format_idr((float)$o->total_amount, $o->currency),
            s($o->gateway ?: '-'),
            get_string('status_' . $o->status, 'local_payid'),
            userdate($o->timecreated),
        ];
    }
    echo html_writer::table($table);
}

echo $OUTPUT->footer();
