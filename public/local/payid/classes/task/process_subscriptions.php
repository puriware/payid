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
 * Scheduled task to process PayID subscription renewals, grace periods, and expirations.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid\task;

use local_payid\subscription_manager;
use local_payid\notifier;

defined('MOODLE_INTERNAL') || die();

/**
 * Processes subscription lifecycle transitions every 30 minutes.
 */
class process_subscriptions extends \core\task\scheduled_task {

    /**
     * Task name.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task_process_subscriptions', 'local_payid');
    }

    /**
     * Execute subscription lifecycle checks.
     */
    public function execute(): void {
        global $DB;

        $now = time();
        $daysbefore = max(1, (int)(get_config('local_payid', 'sub_renewal_days_before') ?: 5));
        $invoicewindow = $now + ($daysbefore * DAYSECS);

        // 1. Auto-generate renewal invoice for active managed subscriptions approaching period end.
        $due = $DB->get_records_select(
            'local_payid_subscriptions',
            "status = 'active' AND cancel_at_period_end = 0 AND auto_invoice = 1 AND pending_renewal_orderid = 0 AND current_period_end > :now AND current_period_end <= :win",
            ['now' => $now, 'win' => $invoicewindow]
        );
        foreach ($due as $sub) {
            try {
                $order = subscription_manager::create_subscription_order(
                    (int)$sub->userid,
                    (int)$sub->planid,
                    '',
                    true,
                    (int)$sub->id,
                    (string)$sub->billing_mode
                );
                subscription_manager::log_event(
                    (int)$sub->id,
                    (int)$sub->userid,
                    'renewal_invoiced',
                    "Auto renewal order {$order->order_number}"
                );
                if ($order->status !== 'paid') {
                    notifier::send_order_created($order);
                }
            } catch (\Throwable $e) {
                mtrace("PayID subscription renewal invoice error (sub {$sub->id}): " . $e->getMessage());
            }
        }

        // 1b. Follow-up renewal reminders at H-3 and H-1 for unpaid pending renewal invoices.
        $pendingrem = $DB->get_records_select(
            'local_payid_subscriptions',
            "status = 'active' AND cancel_at_period_end = 0 AND pending_renewal_orderid > 0 AND current_period_end > :now AND current_period_end <= :win3",
            ['now' => $now, 'win3' => $now + (3 * DAYSECS)]
        );
        foreach ($pendingrem as $sub) {
            $remaining = (int)$sub->current_period_end - $now;
            $evtype = ($remaining <= DAYSECS) ? 'renewal_reminder_1d' : 'renewal_reminder_3d';
            $alreadysent = $DB->record_exists_select(
                'local_payid_sub_events',
                'subscriptionid = :subid AND event_type = :evtype AND timecreated >= :pstart',
                [
                    'subid' => (int)$sub->id,
                    'evtype' => $evtype,
                    'pstart' => (int)$sub->current_period_start,
                ]
            );
            if ($alreadysent) {
                continue;
            }
            $pendingorder = $DB->get_record('local_payid_orders', ['id' => (int)$sub->pending_renewal_orderid]);
            if ($pendingorder &&
                in_array($pendingorder->status, ['pending', 'waiting_payment'], true) &&
                (int)$pendingorder->timecreated <= ($now - (12 * HOURSECS))) {
                try {
                    notifier::send_order_created($pendingorder);
                    subscription_manager::log_event(
                        (int)$sub->id,
                        (int)$sub->userid,
                        $evtype,
                        "Follow-up renewal reminder for {$pendingorder->order_number}"
                    );
                } catch (\Throwable $e) {
                    mtrace("PayID renewal follow-up reminder error (sub {$sub->id}): " . $e->getMessage());
                }
            }
        }

        // 2. Move active subscriptions past current_period_end into past_due (grace period).
        $pastperiod = $DB->get_records_select(
            'local_payid_subscriptions',
            "status = 'active' AND current_period_end <= :now",
            ['now' => $now]
        );
        foreach ($pastperiod as $sub) {
            if ((int)$sub->grace_end > $now) {
                $sub->status = 'past_due';
                $sub->timemodified = $now;
                $DB->update_record('local_payid_subscriptions', $sub);
                subscription_manager::log_event((int)$sub->id, (int)$sub->userid, 'grace_started', 'Entered grace period');
            } else {
                $sub->status = 'expired';
                $sub->timemodified = $now;
                $DB->update_record('local_payid_subscriptions', $sub);
                subscription_manager::suspend_expired_subscription($sub);
                subscription_manager::log_event((int)$sub->id, (int)$sub->userid, 'expired', 'Expired without grace period');
            }
        }

        // 3. Expire & suspend past_due (past grace_end), trialing (past period_end), and cancelled (past period_end).
        $toexpire = $DB->get_records_select(
            'local_payid_subscriptions',
            "(status = 'past_due' AND grace_end <= :now1) OR (status IN ('trialing', 'cancelled') AND current_period_end <= :now2)",
            ['now1' => $now, 'now2' => $now]
        );
        foreach ($toexpire as $sub) {
            $sub->status = 'expired';
            $sub->timemodified = $now;
            $DB->update_record('local_payid_subscriptions', $sub);
            $suspended = subscription_manager::suspend_expired_subscription($sub);
            subscription_manager::log_event(
                (int)$sub->id,
                (int)$sub->userid,
                'expired',
                "Expired & suspended {$suspended} courses"
            );
        }
    }
}
