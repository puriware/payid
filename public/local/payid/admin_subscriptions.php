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
 * Admin Subscriptions & MRR Management Dashboard for local_payid.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_payid\subscription_manager;
use local_payid\catalog_manager;

require_login();
$context = context_system::instance();
require_capability('local/payid:manageorders', $context);

$action = optional_param('action', '', PARAM_ALPHANUMEXT);
$subid = optional_param('subid', 0, PARAM_INT);
$statusfilter = optional_param('status', '', PARAM_ALPHA);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/admin_subscriptions.php', ['status' => $statusfilter]));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('admin_subscriptions', 'local_payid'));
$PAGE->set_heading(get_string('admin_subscriptions', 'local_payid'));

if ($subid > 0 && confirm_sesskey()) {
    $sub = $DB->get_record('local_payid_subscriptions', ['id' => $subid], '*', MUST_EXIST);
    if ($action === 'sync') {
        $enrolled = subscription_manager::sync_user_subscription_enrolments($sub);
        redirect($PAGE->url, get_string('subsynced', 'local_payid', count($enrolled)), null, \core\output\notification::NOTIFY_SUCCESS);
    } else if ($action === 'cancel') {
        subscription_manager::cancel_subscription($subid, (int)$USER->id, false);
        redirect($PAGE->url, get_string('subcancelled', 'local_payid'), null, \core\output\notification::NOTIFY_INFO);
    } else if ($action === 'expire') {
        subscription_manager::cancel_subscription($subid, (int)$USER->id, true);
        redirect($PAGE->url, get_string('subexpirednow', 'local_payid'), null, \core\output\notification::NOTIFY_WARNING);
    }
}

$stats = subscription_manager::get_admin_stats();

$where = [];
$params = [];
if ($statusfilter !== '') {
    $where[] = 's.status = :status';
    $params['status'] = $statusfilter;
}
$wheresql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$sql = "SELECT s.*, p.name AS planname, p.price, p.currency, u.firstname, u.lastname, u.email
          FROM {local_payid_subscriptions} s
          JOIN {local_payid_plans} p ON p.id = s.planid
          JOIN {user} u ON u.id = s.userid
          {$wheresql}
      ORDER BY s.timemodified DESC";
$subs = $DB->get_records_sql($sql, $params, 0, 200);

echo $OUTPUT->header();

echo '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">';
echo '<h3 class="mb-0 fw-bold">' . get_string('admin_subscriptions', 'local_payid') . '</h3>';
echo '<a href="' . (new moodle_url('/local/payid/admin_plans.php'))->out(false) . '" class="btn btn-primary btn-sm">'
    . get_string('admin_plans', 'local_payid') . '</a>';
echo '</div>';

// KPI Cards.
echo '<div class="row g-3 mb-4">';
$kpis = [
    [get_string('sub_mrr', 'local_payid'), catalog_manager::format_idr($stats['mrr'], 'IDR'), 'text-primary'],
    [get_string('sub_status_active', 'local_payid'), $stats['active_count'], 'text-success'],
    [get_string('sub_status_trialing', 'local_payid'), $stats['trialing_count'], 'text-info'],
    [get_string('sub_status_past_due', 'local_payid'), $stats['past_due_count'], 'text-warning'],
    [get_string('sub_status_cancelled', 'local_payid'), $stats['cancelled_count'], 'text-secondary'],
    [get_string('sub_status_expired', 'local_payid'), $stats['expired_count'], 'text-danger'],
];
foreach ($kpis as [$lbl, $val, $cls]) {
    echo '<div class="col-6 col-md-4 col-lg-2"><div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-body p-3">';
    echo '<div class="small text-muted">' . $lbl . '</div>';
    echo '<div class="fs-5 fw-bold mt-1 ' . $cls . '">' . $val . '</div>';
    echo '</div></div></div>';
}
echo '</div>';

// Status Filter Pills.
echo '<div class="d-flex flex-wrap gap-2 mb-3">';
foreach (['' => get_string('all'), 'active' => 'Active', 'trialing' => 'Trialing', 'past_due' => 'Past Due', 'cancelled' => 'Cancelled', 'expired' => 'Expired'] as $k => $v) {
    $btn = ($statusfilter === $k) ? 'btn-primary' : 'btn-outline-secondary';
    echo '<a href="' . (new moodle_url('/local/payid/admin_subscriptions.php', ['status' => $k]))->out(false) . '" class="btn btn-sm rounded-pill ' . $btn . '">' . $v . '</a>';
}
echo '</div>';

// Subscribers Table.
echo '<div class="card shadow-sm border-0 rounded-4"><div class="card-body p-0"><div class="table-responsive">';
echo '<table class="table table-hover align-middle mb-0"><thead class="table-light"><tr>';
echo '<th>' . get_string('user') . '</th>';
echo '<th>' . get_string('planname', 'local_payid') . '</th>';
echo '<th>' . get_string('status') . '</th>';
echo '<th>' . get_string('periodend', 'local_payid') . '</th>';
echo '<th>' . get_string('billingmode', 'local_payid') . '</th>';
echo '<th class="text-end">' . get_string('actions') . '</th>';
echo '</tr></thead><tbody>';

if (empty($subs)) {
    echo '<tr><td colspan="6" class="text-center text-muted py-4">' . get_string('nosubscriptionsyet', 'local_payid') . '</td></tr>';
} else {
    foreach ($subs as $s) {
        $badge = match ($s->status) {
            'active' => 'bg-success',
            'trialing' => 'bg-info text-dark',
            'past_due' => 'bg-warning text-dark',
            'cancelled' => 'bg-secondary',
            default => 'bg-danger',
        };
        echo '<tr>';
        echo '<td><strong>' . s($s->firstname . ' ' . $s->lastname) . '</strong><div class="small text-muted">' . s($s->email) . '</div></td>';
        echo '<td>' . format_string($s->planname) . '<div class="small text-muted">' . catalog_manager::format_idr((float)$s->price, $s->currency) . '</div></td>';
        echo '<td><span class="badge ' . $badge . '">' . get_string('sub_status_' . $s->status, 'local_payid') . '</span></td>';
        echo '<td class="small">' . userdate((int)$s->current_period_end, '%d %b %Y %H:%M') . '</td>';
        echo '<td class="small">' . s($s->billing_mode) . ($s->gateway ? ' (' . s($s->gateway) . ')' : '') . '</td>';
        echo '<td class="text-end">';
        echo '<a href="' . (new moodle_url('/local/payid/admin_subscriptions.php', ['action' => 'sync', 'subid' => $s->id, 'sesskey' => sesskey()]))->out(false) . '" class="btn btn-sm btn-outline-primary me-1">' . get_string('synccourses', 'local_payid') . '</a>';
        if (in_array($s->status, ['active', 'trialing', 'past_due'], true)) {
            echo '<a href="' . (new moodle_url('/local/payid/admin_subscriptions.php', ['action' => 'cancel', 'subid' => $s->id, 'sesskey' => sesskey()]))->out(false) . '" class="btn btn-sm btn-outline-warning me-1">' . get_string('cancel') . '</a>';
            echo '<a href="' . (new moodle_url('/local/payid/admin_subscriptions.php', ['action' => 'expire', 'subid' => $s->id, 'sesskey' => sesskey()]))->out(false) . '" class="btn btn-sm btn-outline-danger">' . get_string('forceexpire', 'local_payid') . '</a>';
        }
        echo '</td></tr>';
    }
}
echo '</tbody></table></div></div></div>';

echo $OUTPUT->footer();
