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
 * Learner self-service My Subscriptions portal for local_payid.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_payid\subscription_manager;
use local_payid\recurring_gateway;
use local_payid\catalog_manager;

require_login();
$context = context_system::instance();

$action = optional_param('action', '', PARAM_ALPHANUMEXT);
$subid = optional_param('subid', 0, PARAM_INT);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/payid/subscriptions.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('mysubscriptions', 'local_payid'));
$PAGE->set_heading(get_string('mysubscriptions', 'local_payid'));

if ($subid > 0 && confirm_sesskey()) {
    $sub = $DB->get_record('local_payid_subscriptions', ['id' => $subid, 'userid' => (int)$USER->id], '*', MUST_EXIST);

    if ($action === 'cancel') {
        subscription_manager::cancel_subscription($subid, (int)$USER->id, false);
        redirect($PAGE->url, get_string('subcancelled', 'local_payid'), null, \core\output\notification::NOTIFY_INFO);
    } else if ($action === 'renew') {
        $order = subscription_manager::create_subscription_order((int)$USER->id, (int)$sub->planid, '', true, $subid);
        if ($order->status === 'paid') {
            redirect($PAGE->url, get_string('subactivated', 'local_payid'), null, \core\output\notification::NOTIFY_SUCCESS);
        }
        redirect(new moodle_url('/local/payid/checkout.php', ['orderid' => $order->id]));
    } else if ($action === 'enable_autodebit') {
        $plan = subscription_manager::get_plan((int)$sub->planid);
        if ($plan && recurring_gateway::is_available('xendit', (int)$plan->accountid)) {
            $res = recurring_gateway::create_xendit_recurring($sub, $plan, $USER);
            if ($res && !empty($res['gateway_sub_id'])) {
                $DB->update_record('local_payid_subscriptions', (object)[
                    'id' => $sub->id,
                    'billing_mode' => 'autodebit',
                    'gateway' => 'xendit',
                    'gateway_sub_id' => $res['gateway_sub_id'],
                    'timemodified' => time(),
                ]);
                if (!empty($res['action_url'])) {
                    redirect($res['action_url']);
                }
                redirect($PAGE->url, get_string('autodebitenabled', 'local_payid'), null, \core\output\notification::NOTIFY_SUCCESS);
            }
        }
        redirect($PAGE->url, get_string('autodebitunavailable', 'local_payid'), null, \core\output\notification::NOTIFY_WARNING);
    }
}

$subs = subscription_manager::get_user_subscriptions((int)$USER->id);

echo $OUTPUT->header();

echo '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">';
echo '<h3 class="mb-0 fw-bold">' . get_string('mysubscriptions', 'local_payid') . '</h3>';
echo '<a href="' . (new moodle_url('/local/payid/plans.php'))->out(false) . '" class="btn btn-primary btn-sm rounded-pill">'
    . get_string('viewmembershipplans', 'local_payid') . '</a>';
echo '</div>';

if (empty($subs)) {
    echo '<div class="card border-0 shadow-sm rounded-4"><div class="card-body text-center py-5">';
    echo '<p class="text-muted mb-3">' . get_string('nosubscriptionsyet', 'local_payid') . '</p>';
    echo '<a href="' . (new moodle_url('/local/payid/plans.php'))->out(false) . '" class="btn btn-primary rounded-pill px-4">'
        . get_string('viewmembershipplans', 'local_payid') . '</a>';
    echo '</div></div>';
} else {
    foreach ($subs as $sub) {
        $plan = $sub->plan;
        if (!$plan) {
            continue;
        }
        $badge = match ($sub->status) {
            'active' => 'bg-success',
            'trialing' => 'bg-info text-dark',
            'past_due' => 'bg-warning text-dark',
            'cancelled' => 'bg-secondary',
            default => 'bg-danger',
        };
        $canautodebit = ($sub->status === 'active'
            && empty($sub->gateway_sub_id)
            && recurring_gateway::is_available('xendit', (int)$plan->accountid));

        echo '<div class="card border-0 shadow-sm rounded-4 mb-3" style="border-top:3.5px solid #13C2C2 !important;">';
        echo '<div class="card-body p-4">';
        echo '<div class="d-flex flex-wrap justify-content-between align-items-start gap-3">';
        echo '<div>';
        echo '<span class="badge ' . $badge . ' mb-2">' . get_string('sub_status_' . $sub->status, 'local_payid') . '</span>';
        echo '<h4 class="fw-bold mb-1">' . format_string($plan->name) . '</h4>';
        echo '<div class="small text-muted">'
            . catalog_manager::format_idr((float)$plan->price, $plan->currency) . ' '
            . subscription_manager::format_interval((int)$plan->billing_interval_count, (string)$plan->billing_interval)
            . ' &bull; ' . (int)$plan->coursecount . ' ' . get_string('courses')
            . '</div>';
        echo '<div class="small mt-2"><strong>' . get_string('periodend', 'local_payid') . ':</strong> '
            . userdate((int)$sub->current_period_end, '%d %B %Y %H:%M') . '</div>';
        echo '</div>';

        echo '<div class="d-flex flex-wrap gap-2">';
        if (!empty($sub->pending_renewal_orderid)) {
            echo '<a href="' . (new moodle_url('/local/payid/checkout.php', ['orderid' => $sub->pending_renewal_orderid]))->out(false) . '" class="btn btn-warning btn-sm rounded-pill fw-bold">'
                . get_string('payrenewalinvoice', 'local_payid') . '</a>';
        }
        if (in_array($sub->status, ['active', 'trialing', 'past_due', 'cancelled', 'expired'], true)) {
            echo '<a href="' . (new moodle_url('/local/payid/subscriptions.php', ['action' => 'renew', 'subid' => $sub->id, 'sesskey' => sesskey()]))->out(false) . '" class="btn btn-primary btn-sm rounded-pill">'
                . get_string('renewnow', 'local_payid') . '</a>';
        }
        if ($canautodebit) {
            echo '<a href="' . (new moodle_url('/local/payid/subscriptions.php', ['action' => 'enable_autodebit', 'subid' => $sub->id, 'sesskey' => sesskey()]))->out(false) . '" class="btn btn-outline-info btn-sm rounded-pill">'
                . get_string('enableautodebit', 'local_payid') . '</a>';
        }
        if (in_array($sub->status, ['active', 'trialing', 'past_due'], true) && empty($sub->cancel_at_period_end)) {
            echo '<a href="' . (new moodle_url('/local/payid/subscriptions.php', ['action' => 'cancel', 'subid' => $sub->id, 'sesskey' => sesskey()]))->out(false) . '" class="btn btn-outline-danger btn-sm rounded-pill">'
                . get_string('cancelsubscription', 'local_payid') . '</a>';
        }
        echo '</div></div>';
        echo '</div></div>';
    }
}

echo $OUTPUT->footer();
