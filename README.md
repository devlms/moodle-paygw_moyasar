# Moyasar for Moodle (mada, Apple Pay, STC Pay)

[![CI](https://github.com/devlms/moodle-paygw_moyasar/actions/workflows/ci.yml/badge.svg)](https://github.com/devlms/moodle-paygw_moyasar/actions/workflows/ci.yml)
[![Maturity](https://img.shields.io/badge/maturity-alpha-orange)](version.php)
[![Sponsor](https://img.shields.io/badge/sponsor-this%20plugin-2438ff)](https://devlms.com/sponsors/?plugin=paygw_moyasar)

A Moodle payment gateway for [Moyasar](https://moyasar.com), the Saudi payment provider: learners pay course fees with mada, Visa, Mastercard, Apple Pay or STC Pay on Moyasar's page. Works with any Moodle feature that takes payments, such as enrolment on payment.

It works on its own, and also as a provider of the DevLMS payment hub, which offers local and international gateways at one checkout.

| Feature | Status |
| --- | --- |
| Payer pays on Moyasar's hosted invoice page: mada, Visa, Mastercard, Apple Pay, STC Pay | Done |
| SAR, plus AED, BHD, KWD, QAR and USD where Moyasar has enabled them (amounts sent in halalas or fils) | Done |
| Test and live mode, set by the secret key (sk_test_ or sk_live_) | Done |
| Every payment confirmed by reading the invoice from Moyasar; a callback or redirect alone never gives access | Done |
| Each payment delivered once, whether the callback or the return page arrives first | Done |
| A failed card attempt can be retried on the same invoice page | Done |
| English, French and Arabic | Done |
| Privacy API: invoices exported and deleted | Done |
| Refunds from Moodle | Not yet. Refund from the Moyasar dashboard. |

![What the payer sees: the price in riyals and one button to Moyasar.](docs/screenshots/checkout.png)

## Set up

1. Install the plugin in `payment/gateway/moyasar` and finish the upgrade.
2. Site administration > Plugins > Payment gateways: enable Moyasar.
3. Site administration > Payments > Payment accounts: open an account, then Moyasar. Paste the secret key from Settings > API keys in your Moyasar dashboard, and enable it.
4. Price the course in SAR (for example with Enrolment on payment) and choose that payment account.

Use a test key first: Moyasar's test mode takes payments without moving money. Test cards are listed in [Moyasar's docs](https://docs.moyasar.com/guides/card-payments/test-cards).

This is an alpha release. The automated tests use the API responses in Moyasar's documentation; we have not yet run it with a real Moyasar account. Make a full test payment before you sell, and [tell us](https://github.com/devlms/moodle-paygw_moyasar/issues) if something goes wrong.

Step by step: [English](https://devlms.com/payment-gateways/moyasar-moodle/), [العربية](https://devlms.com/ar/payment-gateways/moyasar-moodle/).

Nothing needs setting up in the Moyasar dashboard: each invoice tells Moyasar where to send the payer back and where to post the result.

## Requirements

Moodle 4.5 to 5.3. A Moyasar account.

## How it works

The payer chooses Moyasar in Moodle's payment window and goes to a Moyasar invoice page for the exact price. When they come back, or when Moyasar posts the paid invoice to the plugin, the plugin reads the invoice from Moyasar's API with your secret key. Only an invoice Moyasar reports as paid, for the same amount and currency, enrols the learner.

## Sponsors

<!-- sponsors:start -->
No sponsors yet. [Sponsor this plugin](https://devlms.com/sponsors/?plugin=paygw_moyasar): your name or logo, with a link to your site, goes here and on [devlms.com/sponsors](https://devlms.com/sponsors/).
<!-- sponsors:end -->

## Licence

GPL v3 or later. Built by [DevLMS](https://devlms.com), who build custom Moodle plugins and payment integrations. [Get a quote](https://devlms.com/#quote).
