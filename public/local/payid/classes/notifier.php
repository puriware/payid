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
 * Messaging API notification helper for local_payid.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid;

defined('MOODLE_INTERNAL') || die();

/**
 * Sends Moodle notifications for orders, payments, vouchers, and expiry reminders.
 */
class notifier {

    /**
     * Send notification when an order is created.
     *
     * @param \stdClass $order
     */
    public static function send_order_created(\stdClass $order): void {
        $invoiceurl = (new \moodle_url('/local/payid/invoice.php', ['id' => $order->id]))->out(false);
        $a = (object)[
            'ordernumber' => $order->order_number,
            'amount' => catalog_manager::format_idr((float)$order->total_amount, $order->currency),
            'url' => $invoiceurl,
        ];
        self::send(
            (int)$order->userid,
            'order_created',
            get_string('msg_order_created_subject', 'local_payid', $a),
            get_string('msg_order_created_body', 'local_payid', $a),
            $invoiceurl
        );
    }

    /**
     * Send notification when payment is confirmed and access is activated.
     *
     * @param \stdClass $order
     * @param array $courses
     */
    public static function send_payment_success(\stdClass $order, array $courses): void {
        global $DB;
        $invoiceurl = (new \moodle_url('/local/payid/invoice.php', ['id' => $order->id]))->out(false);
        $amountstr = catalog_manager::format_idr((float)$order->total_amount, $order->currency);

        if (($order->order_type ?? 'personal') === 'corporate_seats') {
            $seatcount = !empty($order->seat_batch_id)
                ? $DB->count_records('local_payid_vouchers', ['batch_id' => $order->seat_batch_id])
                : 0;
            $a = (object)[
                'ordernumber' => $order->order_number,
                'amount' => $amountstr,
                'seats' => $seatcount,
                'url' => $invoiceurl,
            ];
            $subject = get_string('msg_corporate_paid_subject', 'local_payid', $a);
            $body = get_string('msg_corporate_paid_body', 'local_payid', $a);
        } else {
            $courselist = implode(', ', array_map(fn($c) => $c->fullname, $courses));
            $a = (object)[
                'ordernumber' => $order->order_number,
                'amount' => $amountstr,
                'courses' => $courselist,
                'url' => $invoiceurl,
            ];
            $subject = get_string('msg_payment_success_subject', 'local_payid', $a);
            $body = get_string('msg_payment_success_body', 'local_payid', $a);
        }

        self::send((int)$order->userid, 'payment_success', $subject, $body, $invoiceurl);

        // Optional: also email downloadable PDF invoice as attachment.
        if (!empty(get_config('local_payid', 'attach_pdf_invoice'))) {
            $user = $DB->get_record('user', ['id' => $order->userid, 'deleted' => 0]);
            if ($user) {
                try {
                    $pdfinfo = invoice_pdf_generator::save_temp_pdf($order);
                    email_to_user(
                        $user,
                        \core_user::get_noreply_user(),
                        $subject,
                        $body,
                        nl2br(s($body)),
                        $pdfinfo['filepath'],
                        $pdfinfo['filename']
                    );
                } catch (\Throwable $e) {
                    debugging('local_payid PDF email attachment failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
                }
            }
        }
    }

    /**
     * Send notification when a voucher is redeemed.
     *
     * @param int $userid
     * @param string $code
     * @param array $courses
     */
    public static function send_voucher_redeemed(int $userid, string $code, array $courses): void {
        $myurl = (new \moodle_url('/my/courses.php'))->out(false);
        $courselist = implode(', ', array_map(fn($c) => $c->fullname, $courses));
        $a = (object)[
            'code' => $code,
            'courses' => $courselist,
            'url' => $myurl,
        ];
        self::send(
            $userid,
            'voucher_redeemed',
            get_string('msg_voucher_redeemed_subject', 'local_payid', $a),
            get_string('msg_voucher_redeemed_body', 'local_payid', $a),
            $myurl
        );
    }

    /**
     * Send enrolment expiry reminder.
     *
     * @param int $userid
     * @param \stdClass $course
     * @param int $daysleft
     * @param int $timeend
     */
    public static function send_expiry_reminder(int $userid, \stdClass $course, int $daysleft, int $timeend): void {
        $catalogurl = (new \moodle_url('/local/payid/index.php'))->out(false);
        $a = (object)[
            'coursename' => $course->fullname,
            'days' => $daysleft,
            'expirydate' => userdate($timeend),
            'url' => $catalogurl,
        ];
        self::send(
            $userid,
            'enrolment_expiring',
            get_string('msg_expiry_reminder_subject', 'local_payid', $a),
            get_string('msg_expiry_reminder_body', 'local_payid', $a),
            $catalogurl
        );
    }

    /**
     * Internal Moodle message dispatcher.
     *
     * @param int $userid
     * @param string $name
     * @param string $subject
     * @param string $body
     * @param string $contexturl
     */
    private static function send(int $userid, string $name, string $subject, string $body, string $contexturl): void {
        global $DB;
        $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0]);
        if (!$user) {
            return;
        }
        $message = new \core\message\message();
        $message->component = 'local_payid';
        $message->name = $name;
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = $subject;
        $message->fullmessage = $body;
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = nl2br(s($body));
        $message->smallmessage = $subject;
        $message->notification = 1;
        $message->contexturl = $contexturl;
        $message->contexturlname = get_string('pluginname', 'local_payid');
        try {
            message_send($message);
        } catch (\Throwable $e) {
            debugging('local_payid notifier failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }
}
