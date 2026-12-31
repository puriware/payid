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
 * PayID enrolment plugin implementation.
 *
 * Supports timed course & bundle enrolment, extend/stacking renewals,
 * default suspend-on-expiry, and inline voucher redemption on course enrol page.
 *
 * @package    enrol_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

use core_enrol\output\enrol_page;

/**
 * PayID enrolment plugin class.
 */
class enrol_payid_plugin extends enrol_plugin {

    /**
     * Returns optional enrolment information icons.
     *
     * @param array $instances
     * @return array
     */
    public function get_info_icons(array $instances): array {
        foreach ($instances as $instance) {
            if ($instance->status == ENROL_INSTANCE_ENABLED) {
                return [new pix_icon('icon', get_string('pluginname', 'enrol_payid'), 'enrol_payid')];
            }
        }
        return [];
    }

    /**
     * Roles are not protected so managers can adjust if needed.
     *
     * @return bool
     */
    public function roles_protected(): bool {
        return false;
    }

    /**
     * Allow manual unenrolment by managers.
     *
     * @param stdClass $instance
     * @return bool
     */
    public function allow_unenrol(stdClass $instance): bool {
        return true;
    }

    /**
     * Allow managers to tweak enrolment period/status.
     *
     * @param stdClass $instance
     * @return bool
     */
    public function allow_manage(stdClass $instance): bool {
        return true;
    }

    /**
     * Show enrol link if enabled.
     *
     * @param stdClass $instance
     * @return bool
     */
    public function show_enrolme_link(stdClass $instance): bool {
        return ($instance->status == ENROL_INSTANCE_ENABLED);
    }

    /**
     * Whether a new instance can be added to a course.
     *
     * @param int $courseid
     * @return bool
     */
    public function can_add_instance($courseid): bool {
        global $DB;
        $context = context_course::instance($courseid, MUST_EXIST);
        if (!has_capability('moodle/course:enrolconfig', $context) || !has_capability('enrol/payid:config', $context)) {
            return false;
        }
        // Only one PayID enrolment instance per course is needed.
        if ($DB->record_exists('enrol', ['courseid' => $courseid, 'enrol' => 'payid'])) {
            return false;
        }
        return true;
    }

    /**
     * Use standard editing UI.
     *
     * @return bool
     */
    public function use_standard_editing_ui(): bool {
        return true;
    }

    /**
     * Allow deleting instance.
     *
     * @param stdClass $instance
     * @return bool
     */
    public function can_delete_instance($instance): bool {
        $context = context_course::instance($instance->courseid);
        return has_capability('enrol/payid:config', $context);
    }

    /**
     * Allow hiding/showing instance.
     *
     * @param stdClass $instance
     * @return bool
     */
    public function can_hide_show_instance($instance): bool {
        $context = context_course::instance($instance->courseid);
        return has_capability('enrol/payid:config', $context);
    }

    /**
     * Ensure a course has an enabled enrol_payid instance and return it.
     *
     * @param int $courseid
     * @return stdClass
     */
    public function get_or_create_instance(int $courseid): stdClass {
        global $DB;

        $instance = $DB->get_record('enrol', ['enrol' => 'payid', 'courseid' => $courseid]);
        if ($instance) {
            if ((int)$instance->status !== ENROL_INSTANCE_ENABLED) {
                $this->update_status($instance, ENROL_INSTANCE_ENABLED);
                $instance->status = ENROL_INSTANCE_ENABLED;
            }
            return $instance;
        }

        $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
        $roleid = (int)$this->get_config('roleid');
        if (!$roleid) {
            $studentroles = get_archetype_roles('student');
            $student = reset($studentroles);
            $roleid = $student ? (int)$student->id : 5;
        }

        $instanceid = $this->add_instance($course, [
            'status' => ENROL_INSTANCE_ENABLED,
            'roleid' => $roleid,
            'enrolperiod' => (int)$this->get_config('enrolperiod', 0),
        ]);

        return $DB->get_record('enrol', ['id' => $instanceid], '*', MUST_EXIST);
    }

    /**
     * Enrol a user or extend (stack) their existing enrolment duration.
     *
     * Renewal policy: extend/stacking. If user already has an active future timeend,
     * the new duration is added on top of the existing timeend; otherwise it starts from now.
     * Suspended enrolments are automatically reactivated (ENROL_USER_ACTIVE).
     *
     * @param int $courseid
     * @param int $userid
     * @param int $durationseconds 0 means lifetime access
     * @param int|null $roleid
     * @return array{action: string, timestart: int, timeend: int, enrolid: int}
     */
    public function enrol_or_extend_user(
        int $courseid,
        int $userid,
        int $durationseconds = 0,
        ?int $roleid = null
    ): array {
        global $DB;

        $instance = $this->get_or_create_instance($courseid);
        $targetroleid = $roleid ?: (int)$instance->roleid;
        if (!$targetroleid) {
            $studentroles = get_archetype_roles('student');
            $student = reset($studentroles);
            $targetroleid = $student ? (int)$student->id : 5;
        }

        $now = time();
        $existing = $DB->get_record('user_enrolments', [
            'enrolid' => $instance->id,
            'userid' => $userid,
        ]);

        $action = $existing ? 'extend' : 'enrol';

        if ($durationseconds <= 0) {
            // Lifetime access.
            $timestart = ($existing && !empty($existing->timestart)) ? (int)$existing->timestart : $now;
            $timeend = 0;
        } else if ($existing && (int)$existing->timeend === 0 && (int)$existing->status === ENROL_USER_ACTIVE) {
            // Already has active lifetime access; keep lifetime.
            $timestart = (int)$existing->timestart ?: $now;
            $timeend = 0;
        } else {
            // Extend / stacking rule.
            $existingend = $existing ? (int)$existing->timeend : 0;
            $base = ($existingend > $now) ? $existingend : $now;
            $timestart = ($existing && !empty($existing->timestart) && (int)$existing->timestart < $now)
                ? (int)$existing->timestart
                : $now;
            $timeend = $base + $durationseconds;
        }

        $this->enrol_user($instance, $userid, $targetroleid, $timestart, $timeend, ENROL_USER_ACTIVE);

        return [
            'action' => $action,
            'timestart' => $timestart,
            'timeend' => $timeend,
            'enrolid' => (int)$instance->id,
        ];
    }

    /**
     * Enrol or update a user's subscription enrolment with an exact target end timestamp.
     * Never downgrades an existing active lifetime enrolment or longer expiry.
     *
     * @param int $courseid
     * @param int $userid
     * @param int $targettimeend Exact period+grace end timestamp
     * @param int|null $roleid
     * @return array{action: string, timestart: int, timeend: int, enrolid: int}
     */
    public function set_subscription_enrolment(
        int $courseid,
        int $userid,
        int $targettimeend,
        ?int $roleid = null
    ): array {
        global $DB;

        $instance = $this->get_or_create_instance($courseid);
        $targetroleid = $roleid ?: (int)$instance->roleid;
        if (!$targetroleid) {
            $studentroles = get_archetype_roles('student');
            $student = reset($studentroles);
            $targetroleid = $student ? (int)$student->id : 5;
        }

        $now = time();
        $existing = $DB->get_record('user_enrolments', [
            'enrolid' => $instance->id,
            'userid' => $userid,
        ]);

        $action = $existing ? 'sync' : 'enrol';
        $timestart = ($existing && !empty($existing->timestart) && (int)$existing->timestart < $now)
            ? (int)$existing->timestart
            : $now;

        if ($existing && (int)$existing->timeend === 0 && (int)$existing->status === ENROL_USER_ACTIVE) {
            // Preserve existing active lifetime enrolment.
            $timeend = 0;
        } else if ($existing && (int)$existing->timeend > $targettimeend && (int)$existing->status === ENROL_USER_ACTIVE) {
            // Preserve longer standalone enrolment.
            $timeend = (int)$existing->timeend;
        } else {
            $timeend = max($now, $targettimeend);
        }

        $this->enrol_user($instance, $userid, $targetroleid, $timestart, $timeend, ENROL_USER_ACTIVE);

        return [
            'action' => $action,
            'timestart' => $timestart,
            'timeend' => $timeend,
            'enrolid' => (int)$instance->id,
        ];
    }

    /**
     * Alias to suspend a user's enrolment in a course (used by subscription expiry).
     *
     * @param int $courseid
     * @param int $userid
     * @return bool
     */
    public function suspend_user_enrolment(int $courseid, int $userid): bool {
        return $this->suspend_user_course($courseid, $userid);
    }

    /**
     * Suspend a user's enrolment in a course (used for refunds or manual revoke).
     *
     * @param int $courseid
     * @param int $userid
     * @return bool
     */
    public function suspend_user_course(int $courseid, int $userid): bool {
        global $DB;

        $instance = $DB->get_record('enrol', ['enrol' => 'payid', 'courseid' => $courseid]);
        if (!$instance) {
            return false;
        }

        $existing = $DB->get_record('user_enrolments', ['enrolid' => $instance->id, 'userid' => $userid]);
        if (!$existing) {
            return false;
        }

        $this->update_user_enrol($instance, $userid, ENROL_USER_SUSPENDED);
        return true;
    }

    /**
     * Hook rendered on the course enrolment page (/enrol/index.php).
     *
     * Shows products (single course & bundles) available in local_payid for this course,
     * plus an inline voucher redemption box for students.
     *
     * @param stdClass $instance
     * @return string
     */
    #[\Override]
    public function enrol_page_hook(stdClass $instance): string {
        global $USER, $OUTPUT, $DB;

        $existing = $DB->get_record('user_enrolments', [
            'userid' => $USER->id,
            'enrolid' => $instance->id,
        ]);
        if ($existing && (int)$existing->status === ENROL_USER_ACTIVE &&
            ((int)$existing->timeend === 0 || (int)$existing->timeend > time())) {
            return '';
        }

        $name = !empty($instance->name)
            ? format_string($instance->name)
            : get_string('pluginname', 'enrol_payid');

        $html = '';

        // Check if local_payid is installed and has products for this course.
        if (class_exists('\local_payid\catalog_manager') && $DB->get_manager()->table_exists('local_payid_products')) {
            $products = \local_payid\catalog_manager::get_active_products_for_course((int)$instance->courseid);
            if (!empty($products)) {
                $html .= html_writer::start_div('payid-enrol-options mb-3');
                foreach ($products as $product) {
                    $purchasemode = (string)($product->purchase_mode ?? 'one_time');
                    $hassub = ($purchasemode !== 'one_time' && !empty($product->linked_planid) && (float)($product->sub_price ?? 0) > 0);
                    $subonly = ($purchasemode === 'subscription' && $hassub);

                    if ($hassub && class_exists('\local_payid\subscription_manager')) {
                        $subinterval = \local_payid\subscription_manager::format_interval(
                            (int)($product->sub_interval_count ?? 1),
                            (string)($product->sub_interval ?? 'month')
                        );
                        $priceformatted = \local_payid\catalog_manager::format_idr((float)$product->sub_price, $product->currency) . ' ' . $subinterval;
                        $durationlabel = $subonly
                            ? get_string('purchasemode_subscription', 'local_payid')
                            : get_string('onetimeavailablebadge', 'local_payid', \local_payid\catalog_manager::format_idr((float)$product->price, $product->currency));
                    } else {
                        $priceformatted = \local_payid\catalog_manager::format_idr((float)$product->price, $product->currency);
                        $durationlabel = \local_payid\catalog_manager::format_duration(
                            (int)$product->duration_value,
                            (string)$product->duration_unit
                        );
                    }

                    $typebadge = $product->type === 'bundle'
                        ? html_writer::span(get_string('type_bundle', 'local_payid'), 'badge bg-info text-dark ms-2')
                        : html_writer::span(get_string('type_single', 'local_payid'), 'badge bg-secondary ms-2');

                    $cardbody = html_writer::tag('h5', format_string($product->name) . $typebadge, ['class' => 'card-title mb-1']);
                    $cardbody .= html_writer::tag('p',
                        html_writer::tag('strong', $priceformatted, ['class' => 'text-primary fs-5']) .
                        ' &bull; ' . s($durationlabel),
                        ['class' => 'mb-2']
                    );

                    if (isguestuser() || !isloggedin()) {
                        $loginurl = new moodle_url(get_login_url());
                        $cardbody .= html_writer::link($loginurl, get_string('loginsite'), ['class' => 'btn btn-primary btn-sm']);
                    } else {
                        $detailurl = new moodle_url('/local/payid/product.php', ['id' => $product->id]);
                        if ($hassub) {
                            $suburl = new moodle_url('/local/payid/product.php', [
                                'id' => $product->id,
                                'action' => 'subscribe_product',
                                'sesskey' => sesskey(),
                            ]);
                            $cardbody .= html_writer::link(
                                $suburl,
                                get_string('subscribenow', 'local_payid'),
                                ['class' => 'btn btn-primary btn-sm me-2']
                            );
                        } else {
                            $addcarturl = new moodle_url('/local/payid/cart.php', [
                                'action' => 'add',
                                'productid' => $product->id,
                                'sesskey' => sesskey(),
                            ]);
                            $cardbody .= html_writer::link(
                                $addcarturl,
                                get_string('addtocart', 'local_payid'),
                                ['class' => 'btn btn-primary btn-sm me-2']
                            );
                        }
                        $cardbody .= html_writer::link(
                            $detailurl,
                            get_string('viewdetails', 'local_payid'),
                            ['class' => 'btn btn-outline-secondary btn-sm']
                        );
                    }

                    $html .= html_writer::div(html_writer::div($cardbody, 'card-body'), 'card mb-2');
                }
                $html .= html_writer::end_div();
            }

            // Inline voucher redemption box for logged-in users.
            if (isloggedin() && !isguestuser()) {
                $redeemurl = new moodle_url('/local/payid/redeem.php');
                $form = html_writer::start_tag('form', [
                    'method' => 'post',
                    'action' => $redeemurl->out(false),
                    'class' => 'd-flex gap-2 align-items-center flex-wrap',
                ]);
                $form .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
                $form .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'courseid', 'value' => $instance->courseid]);
                $form .= html_writer::empty_tag('input', [
                    'type' => 'text',
                    'name' => 'code',
                    'class' => 'form-control form-control-sm',
                    'style' => 'max-width: 260px;',
                    'placeholder' => get_string('vouchercodeplaceholder', 'enrol_payid'),
                    'required' => 'required',
                ]);
                $form .= html_writer::tag('button', get_string('redeemvoucher', 'enrol_payid'), [
                    'type' => 'submit',
                    'class' => 'btn btn-success btn-sm',
                ]);
                $form .= html_writer::end_tag('form');

                $html .= html_writer::div(
                    html_writer::tag('h6', get_string('havevoucher', 'enrol_payid'), ['class' => 'mb-2']) . $form,
                    'p-3 border rounded bg-light'
                );
            }
        }

        if ($html === '') {
            $catalogurl = new moodle_url('/local/payid/index.php');
            $html = html_writer::tag('p', get_string('visitcatalog', 'enrol_payid')) .
                html_writer::link($catalogurl, get_string('browsecatalog', 'enrol_payid'), ['class' => 'btn btn-primary']);
        }

        $enrolpage = new enrol_page(
            instance: $instance,
            header: $name,
            body: $html
        );

        return $OUTPUT->render($enrolpage);
    }

    /**
     * Add elements to the edit instance form.
     *
     * @param stdClass $instance
     * @param MoodleQuickForm $mform
     * @param context $context
     */
    public function edit_instance_form($instance, MoodleQuickForm $mform, $context): void {
        $mform->addElement('text', 'name', get_string('custominstancename', 'enrol'));
        $mform->setType('name', PARAM_TEXT);

        $options = [
            ENROL_INSTANCE_ENABLED => get_string('yes'),
            ENROL_INSTANCE_DISABLED => get_string('no'),
        ];
        $mform->addElement('select', 'status', get_string('status', 'enrol_payid'), $options);
        $mform->setDefault('status', ENROL_INSTANCE_ENABLED);

        $roles = get_default_enrol_roles($context, $instance->roleid ?: $this->get_config('roleid'));
        $mform->addElement('select', 'roleid', get_string('defaultrole', 'enrol_payid'), $roles);
        $mform->setDefault('roleid', $this->get_config('roleid'));

        $mform->addElement('duration', 'enrolperiod', get_string('enrolperiod', 'enrol_payid'), [
            'optional' => true,
            'defaultunit' => DAYSECS,
        ]);
        $mform->setDefault('enrolperiod', $this->get_config('enrolperiod', 0));
    }

    /**
     * Validate edit instance form.
     *
     * @param array $data
     * @param array $files
     * @param object $instance
     * @param context $context
     * @return array
     */
    public function edit_instance_validation($data, $files, $instance, $context): array {
        return [];
    }

    /**
     * Sync enrolments & process expirations.
     *
     * @param progress_trace $trace
     * @return int
     */
    public function sync(progress_trace $trace): int {
        $this->process_expirations($trace);
        return 0;
    }

    /**
     * Restore instance.
     *
     * @param restore_enrolments_structure_step $step
     * @param stdClass $data
     * @param stdClass $course
     * @param int $oldid
     */
    public function restore_instance(restore_enrolments_structure_step $step, stdClass $data, $course, $oldid): void {
        global $DB;
        if ($existing = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'payid'])) {
            $instanceid = $existing->id;
        } else {
            $instanceid = $this->add_instance($course, (array)$data);
        }
        $step->set_mapping('enrol', $oldid, $instanceid);
    }

    /**
     * Restore user enrolment.
     *
     * @param restore_enrolments_structure_step $step
     * @param stdClass $data
     * @param stdClass $instance
     * @param int $userid
     * @param int $oldinstancestatus
     */
    public function restore_user_enrolment(restore_enrolments_structure_step $step, $data, $instance, $userid, $oldinstancestatus): void {
        $this->enrol_user($instance, $userid, null, $data->timestart, $data->timeend, $data->status);
    }
}
