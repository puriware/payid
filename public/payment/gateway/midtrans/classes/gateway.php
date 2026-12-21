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
 * Midtrans payment gateway class.
 *
 * @package    paygw_midtrans
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace paygw_midtrans;

/**
 * Midtrans gateway configuration for Moodle core_payment.
 */
class gateway extends \core_payment\gateway {

    /**
     * Supported currencies (Indonesian Rupiah).
     *
     * @return string[]
     */
    public static function get_supported_currencies(): array {
        return ['IDR'];
    }

    /**
     * Configuration form fields per Payment Account.
     *
     * @param \core_payment\form\account_gateway $form
     */
    public static function add_configuration_to_gateway_form(\core_payment\form\account_gateway $form): void {
        $mform = $form->get_mform();

        $mform->addElement('text', 'merchantid', get_string('merchantid', 'paygw_midtrans'));
        $mform->setType('merchantid', PARAM_TEXT);

        $mform->addElement('text', 'clientkey', get_string('clientkey', 'paygw_midtrans'));
        $mform->setType('clientkey', PARAM_TEXT);

        $mform->addElement('passwordunmask', 'serverkey', get_string('serverkey', 'paygw_midtrans'));
        $mform->setType('serverkey', PARAM_RAW_TRIMMED);

        $mform->addElement('select', 'environment', get_string('environment', 'paygw_midtrans'), [
            'sandbox' => get_string('sandbox', 'paygw_midtrans'),
            'production' => get_string('production', 'paygw_midtrans'),
        ]);
        $mform->setDefault('environment', 'sandbox');

        $mform->addElement('text', 'expiry_minutes', get_string('expiry_minutes', 'paygw_midtrans'));
        $mform->setType('expiry_minutes', PARAM_INT);
        $mform->setDefault('expiry_minutes', 1440);

        $webhookurl = (new \moodle_url('/payment/gateway/midtrans/webhook.php'))->out(false);
        $mform->addElement('static', 'webhookinfo', get_string('webhookurl', 'paygw_midtrans'), '<code>' . s($webhookurl) . '</code>');
    }

    /**
     * Validate gateway configuration before enabling.
     *
     * @param \core_payment\form\account_gateway $form
     * @param \stdClass $data
     * @param array $files
     * @param array $errors
     */
    public static function validate_gateway_form(
        \core_payment\form\account_gateway $form,
        \stdClass $data,
        array $files,
        array &$errors
    ): void {
        if ($data->enabled && (empty($data->clientkey) || empty($data->serverkey))) {
            $errors['enabled'] = get_string('gatewaycannotbeenabled', 'payment');
        }
    }
}
