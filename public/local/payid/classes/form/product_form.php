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
 * Product / Course Package edit form.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form to create or edit a single course or bundle product.
 */
class product_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition(): void {
        global $DB;

        $mform = $this->_form;
        $context = \context_system::instance();

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mform->addElement('text', 'code', get_string('productcode', 'local_payid'), ['size' => 24]);
        $mform->setType('code', PARAM_ALPHANUMEXT);
        $mform->addRule('code', get_string('required'), 'required', null, 'client');

        $mform->addElement('text', 'name', get_string('productname', 'local_payid'), ['size' => 60]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', get_string('required'), 'required', null, 'client');

        $mform->addElement('editor', 'description_editor', get_string('description_en', 'local_payid'));
        $mform->setType('description_editor', PARAM_RAW);

        $mform->addElement('editor', 'description_id_editor', get_string('description_id', 'local_payid'));
        $mform->setType('description_id_editor', PARAM_RAW);

        $mform->addElement('filemanager', 'coverimage', get_string('coverimage', 'local_payid'), null, [
            'subdirs' => 0,
            'maxfiles' => 1,
            'accepted_types' => ['web_image'],
        ]);

        // Multi-course selector (1 course = single, >1 courses = bundle).
        $courses = $DB->get_records_select_menu('course', 'id <> :siteid', ['siteid' => SITEID], 'fullname ASC', 'id, fullname');
        $mform->addElement('autocomplete', 'courseids', get_string('includedcourses', 'local_payid'), $courses, [
            'multiple' => true,
            'noselectionstring' => get_string('selectcourses', 'local_payid'),
        ]);
        $mform->addRule('courseids', get_string('required'), 'required', null, 'client');

        $accounts = \core_payment\helper::get_payment_accounts_menu($context);
        if (empty($accounts)) {
            $mform->addElement('static', 'noaccounts', get_string('paymentaccount', 'payment'),
                \html_writer::span(get_string('noaccountconfigured', 'local_payid'), 'alert alert-warning d-inline-block mb-0 py-1 px-2'));
            $mform->addElement('hidden', 'accountid', 0);
            $mform->setType('accountid', PARAM_INT);
        } else {
            $mform->addElement('select', 'accountid', get_string('paymentaccount', 'payment'), $accounts);
        }

        $modeoptions = [
            'one_time' => get_string('purchasemode_one_time', 'local_payid'),
            'subscription' => get_string('purchasemode_subscription', 'local_payid'),
            'both' => get_string('purchasemode_both', 'local_payid'),
        ];
        $mform->addElement('select', 'purchase_mode', get_string('purchasemode', 'local_payid'), $modeoptions);
        $mform->setDefault('purchase_mode', 'one_time');

        $mform->addElement('text', 'price', get_string('priceidr', 'local_payid'), ['size' => 16]);
        $mform->setType('price', PARAM_FLOAT);
        $mform->setDefault('price', 0);
        $mform->hideIf('price', 'purchase_mode', 'eq', 'subscription');

        $mform->addElement('text', 'compare_price', get_string('comparepriceidr', 'local_payid'), ['size' => 16]);
        $mform->setType('compare_price', PARAM_FLOAT);
        $mform->setDefault('compare_price', 0);
        $mform->hideIf('compare_price', 'purchase_mode', 'eq', 'subscription');

        $mform->addElement('hidden', 'currency', 'IDR');
        $mform->setType('currency', PARAM_ALPHA);

        // Access duration configuration (for One-Time purchases).
        $durationgroup = [];
        $durationgroup[] = $mform->createElement('text', 'duration_value', '', ['size' => 6]);
        $unitoptions = [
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
        $mform->setDefault('duration_unit', 'day');
        $mform->hideIf('durationgroup', 'purchase_mode', 'eq', 'subscription');

        // Optional recurring subscription pricing (for 'subscription' or 'both' modes).
        $mform->addElement('text', 'sub_price', get_string('subpriceidr', 'local_payid'), ['size' => 16]);
        $mform->setType('sub_price', PARAM_FLOAT);
        $mform->setDefault('sub_price', 0);
        $mform->hideIf('sub_price', 'purchase_mode', 'eq', 'one_time');

        $subintervalgroup = [];
        $subintervalgroup[] = $mform->createElement('text', 'sub_interval_count', '', ['size' => 6]);
        $subunits = [
            'day' => get_string('unit_day', 'local_payid'),
            'week' => get_string('unit_week', 'local_payid'),
            'month' => get_string('unit_month', 'local_payid'),
            'year' => get_string('unit_year', 'local_payid'),
        ];
        $subintervalgroup[] = $mform->createElement('select', 'sub_interval', '', $subunits);
        $mform->addGroup($subintervalgroup, 'subintervalgroup', get_string('subinterval', 'local_payid'), ' ', false);
        $mform->setType('sub_interval_count', PARAM_INT);
        $mform->setDefault('sub_interval_count', 1);
        $mform->setDefault('sub_interval', 'month');
        $mform->hideIf('subintervalgroup', 'purchase_mode', 'eq', 'one_time');

        $roles = get_default_enrol_roles($context);
        $studentroles = get_archetype_roles('student');
        $student = reset($studentroles);
        $mform->addElement('select', 'roleid', get_string('assignrole', 'local_payid'), $roles);
        $mform->setDefault('roleid', $student ? $student->id : 5);

        $mform->addElement('text', 'max_sales', get_string('maxsales', 'local_payid'), ['size' => 8]);
        $mform->setType('max_sales', PARAM_INT);
        $mform->setDefault('max_sales', 0);

        $mform->addElement('date_time_selector', 'sale_start', get_string('salestart', 'local_payid'), ['optional' => true]);
        $mform->addElement('date_time_selector', 'sale_end', get_string('saleend', 'local_payid'), ['optional' => true]);

        $statusoptions = [
            'active' => get_string('prodstatus_active', 'local_payid'),
            'draft' => get_string('prodstatus_draft', 'local_payid'),
            'archived' => get_string('prodstatus_archived', 'local_payid'),
        ];
        $mform->addElement('select', 'status', get_string('status'), $statusoptions);
        $mform->setDefault('status', 'active');

        $mform->addElement('text', 'sortorder', get_string('sortorder', 'local_payid'), ['size' => 6]);
        $mform->setType('sortorder', PARAM_INT);
        $mform->setDefault('sortorder', 0);

        $this->add_action_buttons();
    }

    /**
     * Validate unique product code & courses.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        global $DB;
        $errors = parent::validation($data, $files);

        $code = strtoupper(trim($data['code']));
        $existing = $DB->get_record('local_payid_products', ['code' => $code]);
        if ($existing && (int)$existing->id !== (int)$data['id']) {
            $errors['code'] = get_string('productcodeexists', 'local_payid');
        }
        if (empty($data['courseids'])) {
            $errors['courseids'] = get_string('required');
        }
        $mode = $data['purchase_mode'] ?? 'one_time';
        if ($mode !== 'subscription' && (float)($data['price'] ?? 0) < 0) {
            $errors['price'] = get_string('invalidprice', 'local_payid');
        }
        if ($mode !== 'one_time' && (float)($data['sub_price'] ?? 0) <= 0) {
            $errors['sub_price'] = get_string('invalidsubprice', 'local_payid');
        }
        $ispaid = ($mode !== 'subscription' && (float)($data['price'] ?? 0) > 0)
            || ($mode !== 'one_time' && (float)($data['sub_price'] ?? 0) > 0);
        if ($ispaid && empty($data['accountid'])) {
            $errors['accountid'] = get_string('noaccountconfigured', 'local_payid');
        }
        return $errors;
    }
}
