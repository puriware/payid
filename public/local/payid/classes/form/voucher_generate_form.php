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
 * Admin Bulk/Single Enrolment Voucher Generator Form.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form for admin to generate enrolment vouchers (single or bulk batch).
 */
class voucher_generate_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition(): void {
        global $DB;

        $mform = $this->_form;
        $context = \context_system::instance();

        $mform->addElement('text', 'prefix', get_string('voucher_prefix', 'local_payid'), ['size' => 12]);
        $mform->setType('prefix', PARAM_ALPHANUM);
        $mform->setDefault('prefix', 'VCH');
        $mform->addRule('prefix', get_string('required'), 'required', null, 'client');

        $mform->addElement('text', 'count', get_string('voucher_count', 'local_payid'), ['size' => 8]);
        $mform->setType('count', PARAM_INT);
        $mform->setDefault('count', 10);
        $mform->addRule('count', get_string('required'), 'required', null, 'client');

        $products = [0 => get_string('none')] +
            $DB->get_records_menu('local_payid_products', null, 'name ASC', 'id, name');
        $mform->addElement('select', 'productid', get_string('voucher_targetproduct', 'local_payid'), $products);

        $courses = [0 => get_string('none')] +
            $DB->get_records_select_menu('course', 'id <> :siteid', ['siteid' => SITEID], 'fullname ASC', 'id, fullname');
        $mform->addElement('select', 'courseid', get_string('voucher_targetcourse', 'local_payid'), $courses);

        $durationgroup = [];
        $durationgroup[] = $mform->createElement('text', 'duration_value', '', ['size' => 6]);
        $unitoptions = [
            'product' => get_string('unit_followproduct', 'local_payid'),
            'lifetime' => get_string('unit_lifetime', 'local_payid'),
            'day' => get_string('unit_day', 'local_payid'),
            'week' => get_string('unit_week', 'local_payid'),
            'month' => get_string('unit_month', 'local_payid'),
            'year' => get_string('unit_year', 'local_payid'),
        ];
        $durationgroup[] = $mform->createElement('select', 'duration_unit', '', $unitoptions);
        $mform->addGroup($durationgroup, 'durationgroup', get_string('accessduration', 'local_payid'), ' ', false);
        $mform->setType('duration_value', PARAM_INT);
        $mform->setDefault('duration_value', 30);
        $mform->setDefault('duration_unit', 'product');

        $roles = get_default_enrol_roles($context);
        $studentroles = get_archetype_roles('student');
        $student = reset($studentroles);
        $mform->addElement('select', 'roleid', get_string('assignrole', 'local_payid'), $roles);
        $mform->setDefault('roleid', $student ? $student->id : 5);

        $mform->addElement('text', 'max_uses', get_string('voucher_maxuses', 'local_payid'), ['size' => 8]);
        $mform->setType('max_uses', PARAM_INT);
        $mform->setDefault('max_uses', 1);

        $mform->addElement('date_time_selector', 'valid_from', get_string('validfrom', 'local_payid'), ['optional' => true]);
        $mform->addElement('date_time_selector', 'valid_until', get_string('validuntil', 'local_payid'), ['optional' => true]);

        $mform->addElement('text', 'notes', get_string('notes', 'local_payid'), ['size' => 50]);
        $mform->setType('notes', PARAM_TEXT);

        $this->add_action_buttons(true, get_string('generatevouchers', 'local_payid'));
    }

    /**
     * Validate that either productid or courseid is chosen.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (empty($data['productid']) && empty($data['courseid'])) {
            $errors['productid'] = get_string('voucher_targetrequired', 'local_payid');
        }
        if ((int)$data['count'] < 1 || (int)$data['count'] > 1000) {
            $errors['count'] = get_string('voucher_countrange', 'local_payid');
        }
        return $errors;
    }
}
