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

namespace paygw_xendit;

/**
 * Xendit gateway configuration for Moodle core_payment.
 */
class gateway extends \core_payment\gateway {

    public static function get_supported_currencies(): array {
        return ['IDR'];
    }

    public static function add_configuration_to_gateway_form(\core_payment\form\account_gateway $form): void {
        $mform = $form->get_mform();

        $mform->addElement('select', 'environment', get_string('environment', 'paygw_xendit'), [
            'sandbox' => get_string('sandbox', 'paygw_xendit'),
            'production' => get_string('production', 'paygw_xendit'),
        ]);
        $mform->setDefault('environment', 'sandbox');

        $mform->addElement('passwordunmask', 'secretkey', get_string('secretkey', 'paygw_xendit'));
        $mform->setType('secretkey', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('secretkey', 'secretkey', 'paygw_xendit');

        $mform->addElement('text', 'publickey', get_string('publickey', 'paygw_xendit'));
        $mform->setType('publickey', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('publickey', 'publickey', 'paygw_xendit');

        $mform->addElement('passwordunmask', 'callbacktoken', get_string('callbacktoken', 'paygw_xendit'));
        $mform->setType('callbacktoken', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('callbacktoken', 'callbacktoken', 'paygw_xendit');

        $mform->addElement('text', 'payment_methods', get_string('payment_methods', 'paygw_xendit'), ['size' => 50]);
        $mform->setType('payment_methods', PARAM_TEXT);
        $mform->addHelpButton('payment_methods', 'payment_methods', 'paygw_xendit');

        $mform->addElement('text', 'invoice_duration', get_string('invoice_duration', 'paygw_xendit'));
        $mform->setType('invoice_duration', PARAM_INT);
        $mform->setDefault('invoice_duration', 86400);

        $webhookurl = (new \moodle_url('/payment/gateway/xendit/webhook.php'))->out(false);
        $mform->addElement('static', 'webhookinfo', get_string('webhookurl', 'paygw_xendit'), '<code>' . s($webhookurl) . '</code>');
    }

    public static function validate_gateway_form(
        \core_payment\form\account_gateway $form,
        \stdClass $data,
        array $files,
        array &$errors
    ): void {
        if ($data->enabled && (empty($data->secretkey) || empty($data->callbacktoken))) {
            $errors['enabled'] = get_string('gatewaycannotbeenabled', 'payment');
            return;
        }
        $env = $data->environment ?? 'sandbox';
        $secretkey = trim((string)($data->secretkey ?? ''));
        if ($env === 'sandbox' && str_starts_with($secretkey, 'xnd_production_')) {
            $errors['secretkey'] = get_string('keyenvmismatch_sandbox', 'paygw_xendit');
        } else if ($env === 'production' && str_starts_with($secretkey, 'xnd_development_')) {
            $errors['secretkey'] = get_string('keyenvmismatch_production', 'paygw_xendit');
        }
    }
}
