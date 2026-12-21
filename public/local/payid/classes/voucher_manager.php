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
 * Admin Voucher Generation & Student Voucher Enrolment Manager for local_payid.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid;

defined('MOODLE_INTERNAL') || die();

/**
 * Handles bulk/single voucher generation by admin and direct course/bundle enrolment by students.
 */
class voucher_manager {

    /** Characters used for human-readable voucher codes (excludes confusing 0/O/1/I/L). */
    private const CODE_CHARS = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * Generate a cryptographically random voucher code.
     *
     * @param string $prefix
     * @return string
     */
    public static function generate_code(string $prefix = 'VCH'): string {
        $prefix = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($prefix)));
        if ($prefix === '') {
            $prefix = 'VCH';
        }
        $chars = self::CODE_CHARS;
        $max = strlen($chars) - 1;
        $part1 = '';
        $part2 = '';
        for ($i = 0; $i < 4; $i++) {
            $part1 .= $chars[random_int(0, $max)];
            $part2 .= $chars[random_int(0, $max)];
        }
        return "{$prefix}-{$part1}-{$part2}";
    }

    /**
     * Bulk-generate enrolment vouchers for a product (single/bundle) or direct course.
     *
     * @param array $options Keys: prefix, count, productid, courseid, duration_value, duration_unit,
     *                       roleid, max_uses, valid_from, valid_until, notes, createdby
     * @return array{batch_id: string, codes: string[]}
     */
    public static function generate_batch(array $options): array {
        global $DB, $USER;

        $count = max(1, min(1000, (int)($options['count'] ?? 1)));
        $prefix = (string)($options['prefix'] ?? 'VCH');
        $productid = (int)($options['productid'] ?? 0);
        $courseid = (int)($options['courseid'] ?? 0);

        if ($productid <= 0 && $courseid <= 0) {
            throw new \moodle_exception('voucher_targetrequired', 'local_payid');
        }

        $now = time();
        $batchid = 'BATCH-' . date('YmdHis', $now) . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        $codes = [];

        $transaction = $DB->start_delegated_transaction();

        for ($i = 0; $i < $count; $i++) {
            $code = '';
            for ($attempt = 0; $attempt < 20; $attempt++) {
                $candidate = self::generate_code($prefix);
                if (!$DB->record_exists('local_payid_vouchers', ['code' => $candidate])) {
                    $code = $candidate;
                    break;
                }
            }
            if ($code === '') {
                throw new \moodle_exception('voucher_generatefailed', 'local_payid');
            }

            $record = (object)[
                'batch_id' => $batchid,
                'code' => $code,
                'productid' => $productid,
                'courseid' => $courseid,
                'duration_value' => max(0, (int)($options['duration_value'] ?? 0)),
                'duration_unit' => (string)($options['duration_unit'] ?? 'product'),
                'roleid' => (int)($options['roleid'] ?? 0),
                'max_uses' => max(1, (int)($options['max_uses'] ?? 1)),
                'used_count' => 0,
                'valid_from' => (int)($options['valid_from'] ?? 0),
                'valid_until' => (int)($options['valid_until'] ?? 0),
                'enabled' => 1,
                'createdby' => (int)($options['createdby'] ?? $USER->id),
                'notes' => trim((string)($options['notes'] ?? '')),
                'timecreated' => $now,
                'timemodified' => $now,
            ];

            $DB->insert_record('local_payid_vouchers', $record);
            $codes[] = $code;
        }

        $transaction->allow_commit();

        return [
            'batch_id' => $batchid,
            'codes' => $codes,
        ];
    }

    /**
     * Redeem an enrolment voucher for a student and enrol/extend them in the target course(s).
     *
     * Uses Moodle Lock API + DB transaction to guarantee atomic single-use / max-uses enforcement.
     *
     * @param string $code
     * @param int $userid
     * @param int|null $expectedcourseid Optional course ID check when redeemed from course enrol page
     * @return array{courses: array, voucher: \stdClass, durationseconds: int}
     */
    public static function redeem_voucher(string $code, int $userid, ?int $expectedcourseid = null): array {
        global $DB;

        $normalized = strtoupper(trim($code));
        if ($normalized === '') {
            throw new \moodle_exception('voucher_invalid', 'local_payid');
        }

        $lockfactory = \core\lock\lock_config::get_lock_factory('local_payid_voucher');
        $lock = $lockfactory->get_lock('voucher_' . sha1($normalized), 10);
        if (!$lock) {
            throw new \moodle_exception('voucher_busy', 'local_payid');
        }

        try {
            $voucher = $DB->get_record('local_payid_vouchers', ['code' => $normalized]);
            if (!$voucher || empty($voucher->enabled)) {
                throw new \moodle_exception('voucher_invalid', 'local_payid');
            }

            $now = time();
            if (!empty($voucher->valid_from) && $now < (int)$voucher->valid_from) {
                throw new \moodle_exception('voucher_notstarted', 'local_payid');
            }
            if (!empty($voucher->valid_until) && $now > (int)$voucher->valid_until) {
                throw new \moodle_exception('voucher_expired', 'local_payid');
            }
            if ((int)$voucher->max_uses > 0 && (int)$voucher->used_count >= (int)$voucher->max_uses) {
                throw new \moodle_exception('voucher_exhausted', 'local_payid');
            }
            if ($DB->record_exists('local_payid_voucher_uses', ['voucherid' => $voucher->id, 'userid' => $userid])) {
                throw new \moodle_exception('voucher_alreadyused', 'local_payid');
            }

            // Determine target courses and duration.
            $targetcourses = [];
            $durationseconds = 0;
            $roleid = (int)$voucher->roleid ?: null;

            if (!empty($voucher->productid)) {
                $product = catalog_manager::get_product((int)$voucher->productid);
                if (!$product) {
                    throw new \moodle_exception('productnotavailable', 'local_payid');
                }
                foreach ($product->courses as $c) {
                    $targetcourses[] = (int)$c->id;
                }
                if ($voucher->duration_unit === 'product') {
                    $durationseconds = catalog_manager::duration_to_seconds(
                        (int)$product->duration_value,
                        (string)$product->duration_unit
                    );
                } else {
                    $durationseconds = catalog_manager::duration_to_seconds(
                        (int)$voucher->duration_value,
                        (string)$voucher->duration_unit
                    );
                }
                if (!$roleid && !empty($product->roleid)) {
                    $roleid = (int)$product->roleid;
                }
            } else if (!empty($voucher->courseid)) {
                $targetcourses[] = (int)$voucher->courseid;
                $durationseconds = catalog_manager::duration_to_seconds(
                    (int)$voucher->duration_value,
                    (string)$voucher->duration_unit === 'product' ? 'lifetime' : (string)$voucher->duration_unit
                );
            }

            if (empty($targetcourses)) {
                throw new \moodle_exception('voucher_nocourses', 'local_payid');
            }

            if ($expectedcourseid !== null && $expectedcourseid > 0 && !in_array($expectedcourseid, $targetcourses, true)) {
                throw new \moodle_exception('voucher_wrongcourse', 'local_payid');
            }

            /** @var \enrol_payid_plugin $enrolplugin */
            $enrolplugin = enrol_get_plugin('payid');
            if (!$enrolplugin) {
                throw new \moodle_exception('enrolpluginmissing', 'local_payid');
            }

            $transaction = $DB->start_delegated_transaction();

            $enrolledcourses = [];
            foreach ($targetcourses as $cid) {
                $res = $enrolplugin->enrol_or_extend_user($cid, $userid, $durationseconds, $roleid);
                $DB->insert_record('local_payid_enrol_logs', (object)[
                    'orderid' => 0,
                    'voucherid' => (int)$voucher->id,
                    'userid' => $userid,
                    'courseid' => $cid,
                    'timestart' => $res['timestart'],
                    'timeend' => $res['timeend'],
                    'action' => $res['action'],
                    'timecreated' => $now,
                ]);
                $course = $DB->get_record('course', ['id' => $cid], 'id, fullname, shortname', MUST_EXIST);
                $course->timeend = $res['timeend'];
                $enrolledcourses[] = $course;
            }

            $DB->insert_record('local_payid_voucher_uses', (object)[
                'voucherid' => (int)$voucher->id,
                'userid' => $userid,
                'timecreated' => $now,
            ]);

            $DB->execute(
                "UPDATE {local_payid_vouchers} SET used_count = used_count + 1, timemodified = :now WHERE id = :id",
                ['now' => $now, 'id' => $voucher->id]
            );

            $transaction->allow_commit();

            \local_payid\event\voucher_redeemed::create([
                'objectid' => (int)$voucher->id,
                'context' => \context_system::instance(),
                'userid' => $userid,
            ])->trigger();

            notifier::send_voucher_redeemed($userid, $voucher->code, $enrolledcourses);

            return [
                'courses' => $enrolledcourses,
                'voucher' => $voucher,
                'durationseconds' => $durationseconds,
            ];
        } finally {
            $lock->release();
        }
    }
}
