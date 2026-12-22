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

/**
 * Strings for paygw_moyasar.
 *
 * @package    paygw_moyasar
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['back'] = 'Back';
$string['callbackurl'] = 'Callback URL';
$string['callbackurl_help'] = 'Moyasar is given this address with each invoice, so there is nothing to set up in the Moyasar dashboard. If you also add a webhook there for payment_paid, use the same address.';
$string['canceled'] = 'This payment link expired or was canceled. Nothing was charged.';
$string['checkagain'] = 'Check again';
$string['error:api'] = 'Moyasar: {$a}';
$string['error:busy'] = 'This payment is being checked right now. Try again in a moment.';
$string['error:currency'] = 'Moyasar takes SAR, AED, BHD, KWD, QAR and USD. Prices in other currencies cannot be paid with it.';
$string['error:generic'] = '{$a}';
$string['error:minimum'] = 'Moyasar needs at least 1.00 (0.100 in BHD or KWD) to take a payment.';
$string['error:owner'] = 'The payment went through, but {$a} could not record it. Contact the site administrator.';
$string['error:secretkey'] = 'Enter a Moyasar secret key. Test keys start with sk_test_, live keys with sk_live_. The publishable key (pk_) does not work here.';
$string['event:paymentfailed'] = 'Moyasar payment failed or canceled';
$string['event:paymentreceived'] = 'Moyasar payment received';
$string['failed'] = 'The last attempt did not go through. Nothing was charged; you can try again on the same payment page.';
$string['gatewaydescription'] = 'mada, Visa, Mastercard, Apple Pay and STC Pay, through Moyasar (Saudi Arabia).';
$string['gatewayname'] = 'mada, card, Apple Pay or STC Pay (Moyasar)';
$string['method:moyasar'] = 'Pay now';
$string['method:moyasar_help'] = 'mada, Visa, Mastercard, Apple Pay or STC Pay';
$string['paid'] = 'Payment received. Thank you.';
$string['paywith'] = 'Pay with Moyasar';
$string['pluginname'] = 'Moyasar';
$string['pluginname_desc'] = 'mada, Visa, Mastercard, Apple Pay and STC Pay, through Moyasar (Saudi Arabia).';
$string['privacy:metadata:moyasar'] = 'To take a payment, the amount, the currency, a description of what is paid for and a reference are sent to Moyasar. The payer enters their card or wallet details on Moyasar\'s page, not in Moodle.';
$string['privacy:metadata:moyasar:amount'] = 'The amount to pay.';
$string['privacy:metadata:moyasar:description'] = 'What is paid for.';
$string['privacy:metadata:moyasar:metadata'] = 'A reference to this payment in Moodle.';
$string['privacy:metadata:paygw_moyasar'] = 'Moyasar invoices started on this site.';
$string['privacy:metadata:paygw_moyasar:amount'] = 'The amount charged.';
$string['privacy:metadata:paygw_moyasar:invoiceid'] = 'The invoice id at Moyasar.';
$string['privacy:metadata:paygw_moyasar:method'] = 'Always Moyasar: the payer picks the card or wallet on Moyasar\'s page.';
$string['privacy:metadata:paygw_moyasar:status'] = 'Whether the invoice is pending, paid, failed or canceled.';
$string['privacy:metadata:paygw_moyasar:timecreated'] = 'When the invoice was started.';
$string['privacy:metadata:paygw_moyasar:userid'] = 'The person paying.';
$string['redirectnote'] = 'You pay on Moyasar\'s secure page, then come back here.';
$string['secretkey'] = 'Secret key';
$string['secretkey_help'] = 'From Settings, API keys in your Moyasar dashboard. A test key (sk_test_...) uses Moyasar\'s test mode, where no money moves; a live key (sk_live_...) takes real payments.';
$string['secretsaved'] = 'Saved. Leave empty to keep it.';
$string['waiting'] = 'Moyasar has not confirmed this payment yet. This usually takes a few seconds.';
