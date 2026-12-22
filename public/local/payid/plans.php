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
 * Public Membership / Subscription Plans showcase & checkout initiator for local_payid.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_payid\subscription_manager;
use local_payid\catalog_manager;

$action = optional_param('action', '', PARAM_ALPHANUMEXT);
$planid = optional_param('planid', 0, PARAM_INT);

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/plans.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('membershipplans', 'local_payid'));
$PAGE->set_heading(get_string('membershipplans', 'local_payid'));

if ($planid > 0 && in_array($action, ['subscribe', 'trial'], true)) {
    require_login();
    require_sesskey();

    if ($action === 'trial') {
        subscription_manager::start_free_trial((int)$USER->id, $planid);
        redirect(
            new moodle_url('/local/payid/subscriptions.php'),
            get_string('trialstarted', 'local_payid'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }

    $order = subscription_manager::create_subscription_order((int)$USER->id, $planid);
    if ($order->status === 'paid') {
        redirect(
            new moodle_url('/local/payid/subscriptions.php'),
            get_string('subactivated', 'local_payid'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    redirect(new moodle_url('/local/payid/checkout.php', ['orderid' => $order->id]));
}

$plans = subscription_manager::get_active_plans();
$isloggedin = isloggedin() && !isguestuser();
$activesub = $isloggedin ? subscription_manager::get_user_active_subscription((int)$USER->id) : false;
$switchpolicy = (string)(get_config('local_payid', 'sub_switch_policy') ?: 'stack');

echo $OUTPUT->header();

echo '<div class="text-center mb-4">';
echo '<p class="text-muted mx-auto mb-3" style="max-width:600px;">' . get_string('membershipplans_sub', 'local_payid') . '</p>';
if ($activesub) {
    echo '<a href="' . (new moodle_url('/local/payid/subscriptions.php'))->out(false) . '" class="btn btn-outline-primary btn-sm rounded-pill">'
        . '<i class="fa fa-id-card-o me-1"></i>' . get_string('mysubscriptions', 'local_payid') . '</a>';
}
echo '</div>';

if (empty($plans)) {
    echo '<div class="alert alert-info text-center rounded-4">' . get_string('noplansavailable', 'local_payid') . '</div>';
} else {
    echo '<div class="row g-4 justify-content-center">';
    foreach ($plans as $plan) {
        $iscurrent = ($activesub && (int)$activesub->planid === (int)$plan->id);
        $featured = !empty($plan->featured);
        $cantrial = $isloggedin && subscription_manager::can_start_trial((int)$USER->id, $plan);
        $proratecredit = ($activesub && !$iscurrent && $switchpolicy === 'prorate')
            ? subscription_manager::calculate_proration_credit($activesub, $plan)
            : 0.0;

        $cardcls = $featured ? 'border-primary shadow' : 'border shadow-sm';
        echo '<div class="col-12 col-md-6 col-lg-4">';
        echo '<div class="card h-100 rounded-4 position-relative overflow-hidden ' . $cardcls . '" style="border-top:4px solid ' . ($featured ? '#F5B942' : '#13C2C2') . ';">';
        echo '<div class="position-relative" style="aspect-ratio:16/9;overflow:hidden;background:linear-gradient(135deg,#182952 0%,#243b6b 65%,#13C2C2 100%);">';
        if (!empty($plan->imageurl)) {
            echo '<img src="' . s($plan->imageurl) . '" alt="' . s($plan->name) . '" class="w-100 h-100" style="object-fit:cover;" loading="lazy">';
        } else {
            echo '<div class="w-100 h-100 d-flex align-items-center justify-content-center" style="color:rgba(255,255,255,0.28);font-size:2.75rem;">'
                . '<i class="fa fa-diamond" aria-hidden="true"></i></div>';
        }
        if ($featured) {
            echo '<span class="badge rounded-pill position-absolute top-0 end-0 m-3 text-white shadow-sm" style="background:#D97236;">BEST VALUE</span>';
        }
        echo '</div>';
        echo '<div class="card-body d-flex flex-column p-4">';
        echo '<h4 class="fw-bold mb-1">' . format_string($plan->name) . '</h4>';
        if (!empty($plan->description)) {
            echo '<p class="text-muted small mb-3">' . format_text($plan->description, $plan->descriptionformat) . '</p>';
        }
        echo '<div class="my-3">';
        echo '<span class="fs-2 fw-bold">' . catalog_manager::format_idr((float)$plan->price, $plan->currency) . '</span>';
        echo ' <span class="text-muted small">' . subscription_manager::format_interval((int)$plan->billing_interval_count, (string)$plan->billing_interval) . '</span>';
        if (!empty($plan->compare_price) && (float)$plan->compare_price > (float)$plan->price) {
            echo '<div class="small text-muted text-decoration-line-through">' . catalog_manager::format_idr((float)$plan->compare_price, $plan->currency) . '</div>';
        }
        if ($proratecredit > 0) {
            echo '<div class="small text-success fw-semibold mt-1">' . get_string('prorationcredit', 'local_payid', catalog_manager::format_idr($proratecredit, $plan->currency)) . '</div>';
        }
        echo '</div>';

        $scopelabel = match ($plan->scope_type) {
            'all_courses' => get_string('planscope_all_label', 'local_payid'),
            'categories' => get_string('planscope_categories_label', 'local_payid', (int)$plan->coursecount),
            default => get_string('planscope_courses_label', 'local_payid', (int)$plan->coursecount),
        };
        echo '<ul class="list-unstyled small mb-4 flex-grow-1">';
        echo '<li class="mb-2"><i class="fa fa-check-circle text-success me-2"></i>' . $scopelabel . '</li>';
        if (!empty($plan->auto_enroll_new)) {
            echo '<li class="mb-2"><i class="fa fa-check-circle text-success me-2"></i>' . get_string('includesnewcourses', 'local_payid') . '</li>';
        }
        if ((int)$plan->grace_days > 0) {
            echo '<li class="mb-2"><i class="fa fa-check-circle text-success me-2"></i>' . get_string('graceperiodinfo', 'local_payid', (int)$plan->grace_days) . '</li>';
        }
        echo '</ul>';

        echo '<div class="mt-auto d-flex flex-column gap-2">';
        if (!$isloggedin) {
            echo '<a href="' . (new moodle_url(get_login_url()))->out(false) . '" class="btn btn-primary rounded-pill w-100 fw-bold">'
                . get_string('logintobuy', 'local_payid') . '</a>';
        } else if ($iscurrent) {
            echo '<a href="' . (new moodle_url('/local/payid/plans.php', ['action' => 'subscribe', 'planid' => $plan->id, 'sesskey' => sesskey()]))->out(false) . '" class="btn btn-outline-primary rounded-pill w-100 fw-bold">'
                . get_string('renewnow', 'local_payid') . '</a>';
        } else {
            if ($cantrial) {
                echo '<a href="' . (new moodle_url('/local/payid/plans.php', ['action' => 'trial', 'planid' => $plan->id, 'sesskey' => sesskey()]))->out(false) . '" class="btn btn-outline-success rounded-pill w-100 fw-bold">'
                    . get_string('startfreetrial', 'local_payid', (int)$plan->trial_days) . '</a>';
            }
            $ctatext = $activesub ? get_string('switchplan', 'local_payid') : get_string('subscribenow', 'local_payid');
            echo '<a href="' . (new moodle_url('/local/payid/plans.php', ['action' => 'subscribe', 'planid' => $plan->id, 'sesskey' => sesskey()]))->out(false) . '" class="btn btn-primary rounded-pill w-100 fw-bold">'
                . $ctatext . '</a>';
        }
        echo '</div></div></div></div>';
    }
    echo '</div>';
}

echo $OUTPUT->footer();
