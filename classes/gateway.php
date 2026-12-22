<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace paygw_moyasar;

/**
 * Moyasar (Saudi Arabia): mada, Visa, Mastercard, Apple Pay and STC Pay on a hosted invoice page.
 *
 * @package    paygw_moyasar
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class gateway extends \core_payment\gateway {
    /** @var array The one method: the payer chooses mada, a card, Apple Pay or STC Pay on Moyasar's page. */
    public const METHODS = ['moyasar'];

    /**
     * Currencies Moyasar takes. Anything but SAR works for Visa and Mastercard only, once Moyasar enables it.
     *
     * @return string[]
     */
    public static function get_supported_currencies(): array {
        return ['AED', 'BHD', 'KWD', 'QAR', 'SAR', 'USD'];
    }

    /**
     * The secret key, and where Moyasar sends payers and results (nothing to set up there).
     *
     * @param \core_payment\form\account_gateway $form
     */
    public static function add_configuration_to_gateway_form(\core_payment\form\account_gateway $form): void {
        \MoodleQuickForm::registerElementType(
            'paygw_moyasar_secret',
            __DIR__ . '/form/secret_element.php',
            form\secret_element::class
        );
        $saved = $form->get_gateway_persistent()->get_configuration();
        $secret = fn(string $name): array =>
            !empty($saved[$name]) ? ['placeholder' => get_string('secretsaved', 'paygw_moyasar')] : [];
        $mform = $form->get_mform();
        $mform->addElement('paygw_moyasar_secret', 'secretkey', get_string('secretkey', 'paygw_moyasar'), $secret('secretkey'));
        $mform->setType('secretkey', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('secretkey', 'secretkey', 'paygw_moyasar');
        $mform->addElement(
            'static',
            'callbackurl',
            get_string('callbackurl', 'paygw_moyasar'),
            \html_writer::tag('code', (new \moodle_url('/payment/gateway/moyasar/callback.php'))->out(false)) .
            \html_writer::div(get_string('callbackurl_help', 'paygw_moyasar'), 'form-text text-muted')
        );
    }

    /**
     * A secret key is needed once the gateway is on.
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
        if (!empty($data->enabled) && !api\client::key_mode((string) ($data->secretkey ?? ''))) {
            $errors['secretkey'] = get_string('error:secretkey', 'paygw_moyasar');
        }
    }

    /**
     * Methods offered with these settings.
     *
     * @param array $config
     * @return string[]
     */
    public static function methods(array $config): array {
        return self::METHODS;
    }
}
