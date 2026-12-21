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
 * Discount Coupon edit form.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_payid\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form to create or edit a cart discount coupon.
 */
class coupon_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition(): void {
        global $DB;

        $mform = $this->_form;

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mform->addElement('text', 'code', get_string('couponcode', 'local_payid'), ['size' => 24]);
        $mform->setType('code', PARAM_ALPHANUMEXT);
        $mform->addRule('code', get_string('required'), 'required', null, 'client');

        $mform->addElement('select', 'discount_type', get_string('discounttype', 'local_payid'), [
            'percent' => get_string('discount_percent', 'local_payid'),
            'fixed' => get_string('discount_fixed', 'local_payid'),
        ]);

        $mform->addElement('text', 'discount_value', get_string('discountvalue', 'local_payid'), ['size' => 14]);
        $mform->setType('discount_value', PARAM_FLOAT);
        $mform->addRule('discount_value', get_string('required'), 'required', null, 'client');

        $mform->addElement('text', 'min_purchase', get_string('minpurchase', 'local_payid'), ['size' => 14]);
        $mform->setType('min_purchase', PARAM_FLOAT);
        $mform->setDefault('min_purchase', 0);

        $mform->addElement('text', 'max_discount', get_string('maxdiscount', 'local_payid'), ['size' => 14]);
        $mform->setType('max_discount', PARAM_FLOAT);
        $mform->setDefault('max_discount', 0);

        $mform->addElement('text', 'max_uses', get_string('maxuses', 'local_payid'), ['size' => 8]);
        $mform->setType('max_uses', PARAM_INT);
        $mform->setDefault('max_uses', 0);

        $mform->addElement('text', 'max_uses_per_user', get_string('maxusesperuser', 'local_payid'), ['size' => 8]);
        $mform->setType('max_uses_per_user', PARAM_INT);
        $mform->setDefault('max_uses_per_user', 1);

        $products = [0 => get_string('allproducts', 'local_payid')] +
            $DB->get_records_menu('local_payid_products', null, 'name ASC', 'id, name');
        $mform->addElement('select', 'productid', get_string('restrictproduct', 'local_payid'), $products);

        $mform->addElement('date_time_selector', 'valid_from', get_string('validfrom', 'local_payid'), ['optional' => true]);
        $mform->addElement('date_time_selector', 'valid_until', get_string('validuntil', 'local_payid'), ['optional' => true]);

        $mform->addElement('advcheckbox', 'enabled', get_string('enabled', 'local_payid'));
        $mform->setDefault('enabled', 1);

        $this->add_action_buttons();
    }

    /**
     * Validate coupon code uniqueness, discount bounds, and validity window.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        global $DB;
        $errors = parent::validation($data, $files);

        $code = strtoupper(trim($data['code'] ?? ''));
        $existing = $DB->get_record('local_payid_coupons', ['code' => $code]);
        if ($existing && (int)$existing->id !== (int)($data['id'] ?? 0)) {
            $errors['code'] = get_string('couponcodeexists', 'local_payid');
        }

        $value = (float)($data['discount_value'] ?? 0);
        if ($value <= 0) {
            $errors['discount_value'] = get_string('invalidcouponvalue', 'local_payid');
        } else if (($data['discount_type'] ?? '') === 'percent' && $value > 100) {
            $errors['discount_value'] = get_string('invalidcouponpercent', 'local_payid');
        }

        if (!empty($data['valid_from']) && !empty($data['valid_until']) && $data['valid_until'] < $data['valid_from']) {
            $errors['valid_until'] = get_string('invaliddatewindow', 'local_payid');
        }

        return $errors;
    }
}
