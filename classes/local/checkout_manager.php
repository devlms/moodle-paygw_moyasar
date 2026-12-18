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

namespace paygw_moyasar\local;

use core_payment\helper;
use paygw_moyasar\api\api_exception;
use paygw_moyasar\api\client;
use stdClass;

/**
 * The life of an invoice: created as pending, then paid or canceled for good; failed until the payer tries again.
 *
 * Every change of status happens here, under a lock per invoice, and only after reading the invoice from
 * Moyasar: a callback or a redirect only says "look again", never "it is paid". A paid invoice is delivered
 * once, whichever of the callback and the return page arrives first.
 *
 * @package    paygw_moyasar
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class checkout_manager {
    /** @var string Waiting for the payer. */
    public const PENDING = 'pending';
    /** @var string Paid and delivered. */
    public const PAID = 'paid';
    /** @var string The payment failed. */
    public const FAILED = 'failed';
    /** @var string The invoice expired or was canceled. */
    public const CANCELED = 'canceled';

    /** @var string This gateway, when it delivers the order itself. */
    public const SELF = 'paygw_moyasar';

    /** @var \curl|null For tests. */
    public static ?\curl $curl = null;

    /**
     * Start paying for an item: create the invoice and return the URL to send the payer to.
     *
     * @param string $component
     * @param string $paymentarea
     * @param int $itemid
     * @param int $userid
     * @param string $method Always moyasar: the payer picks mada, a card, Apple Pay or STC Pay on Moyasar's page.
     * @param string $description
     * @param string $owner Component that delivers the order when paid (a hub), or this gateway.
     * @param string|null $reference The owner's own reference.
     * @param float|null $amount Amount to charge, for an owner that priced the item itself.
     * @return string Moyasar's invoice URL.
     */
    public static function start(
        string $component,
        string $paymentarea,
        int $itemid,
        int $userid,
        string $method,
        string $description,
        string $owner = self::SELF,
        ?string $reference = null,
        ?float $amount = null
    ): string {
        global $DB;
        $payable = helper::get_payable($component, $paymentarea, $itemid);
        $config = helper::get_gateway_configuration($component, $paymentarea, $itemid, 'moyasar');
        $currency = strtoupper($payable->get_currency());
        if (!in_array($currency, \paygw_moyasar\gateway::get_supported_currencies(), true)) {
            throw new \moodle_exception('error:currency', 'paygw_moyasar');
        }
        if ($amount === null) {
            $amount = helper::get_rounded_cost($payable->get_amount(), $currency, helper::get_gateway_surcharge('moyasar'));
        }
        $minor = client::minor_units($amount, $currency);
        // Moyasar refuses invoices under 100 of the smallest unit (1 riyal, 0.1 dinar).
        if ($minor < 100) {
            throw new \moodle_exception('error:minimum', 'paygw_moyasar');
        }
        $now = time();
        $row = (object) [
            'accountid' => $payable->get_account_id(),
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
            'userid' => $userid,
            'amount' => $minor,
            'currency' => $currency,
            'method' => 'moyasar',
            'status' => self::PENDING,
            'owner' => $owner,
            'reference' => $reference,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $row->id = $DB->insert_record('paygw_moyasar', $row);
        $invoice = self::client($config)->create_invoice(client::invoice_payload(
            $minor,
            $currency,
            shorten_text(format_string($description, true, ['escape' => false]), 250),
            (new \moodle_url('/payment/gateway/moyasar/callback.php'))->out(false),
            (new \moodle_url('/payment/gateway/moyasar/return.php', ['id' => $row->id]))->out(false),
            ['moodle_row' => (string) $row->id]
        ));
        $DB->update_record('paygw_moyasar', (object) ['id' => $row->id, 'invoiceid' => (string) $invoice['id'],
            'timemodified' => time()]);
        return (string) $invoice['url'];
    }

    /**
     * Read an invoice from Moyasar and move it on: deliver it if paid, close it if it expired.
     *
     * A failed attempt is recorded but not final: the payer can try another card on the same invoice page.
     *
     * @param int $id Our row.
     * @return stdClass The row after the update.
     */
    public static function sync(int $id): stdClass {
        global $DB;
        $lock = \core\lock\lock_config::get_lock_factory('paygw_moyasar')->get_lock('invoice_' . $id, 15);
        if (!$lock) {
            throw new \moodle_exception('error:busy', 'paygw_moyasar');
        }
        try {
            $row = $DB->get_record('paygw_moyasar', ['id' => $id], '*', MUST_EXIST);
            if (!in_array($row->status, [self::PENDING, self::FAILED], true) || empty($row->invoiceid)) {
                return $row;
            }
            $remote = self::client(self::account_config((int) $row->accountid))->get_invoice($row->invoiceid);
            $status = (string) ($remote['status'] ?? '');
            if ($status === 'paid') {
                // The amount and currency charged must be the ones we asked for.
                $samecurrency = strtoupper((string) ($remote['currency'] ?? '')) === $row->currency;
                if ((int) ($remote['amount'] ?? -1) !== (int) $row->amount || !$samecurrency) {
                    self::move($row, self::FAILED);
                    debugging("Moyasar invoice {$row->invoiceid}: amount or currency does not match", DEBUG_NORMAL);
                    return $row;
                }
                // Saving the payment, delivering the order and marking the row paid succeed or fail together,
                // so a retry never records the payment twice.
                $transaction = $DB->start_delegated_transaction();
                $before = $row->status;
                try {
                    $row->paymentid = self::deliver($row);
                    self::move($row, self::PAID);
                    $transaction->allow_commit();
                } catch (\Throwable $e) {
                    $row->status = $before;
                    $transaction->rollback($e);
                }
            } else if ($status === 'failed' && $row->status !== self::FAILED) {
                self::move($row, self::FAILED);
            } else if (in_array($status, ['canceled', 'expired', 'voided'], true)) {
                self::move($row, self::CANCELED);
            }
            return $row;
        } finally {
            $lock->release();
        }
    }

    /**
     * Hand the paid order over: save the payment and deliver it here, or let the owner (a hub) do it.
     *
     * @param stdClass $row
     * @return int core payments id
     */
    private static function deliver(stdClass $row): int {
        $major = client::major_units((int) $row->amount, $row->currency);
        if ($row->owner !== self::SELF) {
            $paymentid = component_class_callback(
                '\\' . $row->owner . '\\hub',
                'complete',
                [(string) $row->reference, 'moyasar', $major, $row->currency],
                null
            );
            if (!$paymentid) {
                throw new \moodle_exception('error:owner', 'paygw_moyasar', '', $row->owner);
            }
            return (int) $paymentid;
        }
        $paymentid = helper::save_payment(
            (int) $row->accountid,
            $row->component,
            $row->paymentarea,
            (int) $row->itemid,
            (int) $row->userid,
            $major,
            $row->currency,
            'moyasar'
        );
        helper::deliver_order($row->component, $row->paymentarea, (int) $row->itemid, $paymentid, (int) $row->userid);
        return $paymentid;
    }

    /**
     * Record a new status.
     *
     * @param stdClass $row
     * @param string $status
     */
    private static function move(stdClass $row, string $status): void {
        global $DB;
        $row->status = $status;
        $row->timemodified = time();
        $DB->update_record('paygw_moyasar', (object) ['id' => $row->id, 'status' => $status,
            'paymentid' => $row->paymentid ?? null, 'timemodified' => $row->timemodified]);
        $event = $status === self::PAID ? \paygw_moyasar\event\payment_received::class
            : \paygw_moyasar\event\payment_failed::class;
        $event::create([
            'context' => \context_system::instance(),
            'objectid' => $row->id,
            'relateduserid' => $row->userid,
            'other' => ['component' => $row->component, 'paymentarea' => $row->paymentarea, 'itemid' => (int) $row->itemid,
                'amount' => client::major_units((int) $row->amount, $row->currency), 'currency' => $row->currency,
                'gateway' => 'moyasar'],
        ])->trigger();
    }

    /**
     * Our row for a Moyasar invoice id.
     *
     * @param string $invoiceid
     * @return stdClass|null
     */
    public static function find(string $invoiceid): ?stdClass {
        global $DB;
        return $DB->get_record('paygw_moyasar', ['invoiceid' => $invoiceid]) ?: null;
    }

    /**
     * The Moyasar settings of a payment account.
     *
     * @param int $accountid
     * @return array
     */
    public static function account_config(int $accountid): array {
        // All gateways, not only enabled ones: a invoice started before the gateway was switched off must still settle.
        $gateways = (new \core_payment\account($accountid))->get_gateways(false);
        return isset($gateways['moyasar']) ? $gateways['moyasar']->get_configuration() : [];
    }

    /**
     * An API client for some settings.
     *
     * @param array $config
     * @return client
     */
    private static function client(array $config): client {
        return new client((string) ($config['secretkey'] ?? ''), self::$curl);
    }
}
