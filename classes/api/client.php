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

namespace paygw_moyasar\api;

/**
 * Moyasar API v1: create an invoice, read one back.
 *
 * Authentication is HTTP Basic with the secret key as the user name and no password. Test keys (sk_test_...) and
 * live keys (sk_live_...) use the same address; the key decides the mode. Every call goes through Moodle's curl, so
 * the site's proxy and blocked hosts apply and PHPUnit can mock the responses.
 *
 * @package    paygw_moyasar
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class client {
    /** @var string API base URL, for test and live keys alike. */
    public const BASE_URL = 'https://api.moyasar.com/v1';

    /** @var array Currencies with 1000 minor units (fils); the others have 100. */
    private const THOUSANDS = ['BHD', 'KWD'];

    /**
     * Constructor.
     *
     * @param string $secretkey sk_test_... or sk_live_...
     * @param \curl|null $curl For tests; a new curl per request otherwise.
     */
    public function __construct(
        /** @var string The secret key. */
        private readonly string $secretkey,
        /** @var \curl|null Curl to use, for tests. */
        private readonly ?\curl $curl = null
    ) {
        if (!self::key_mode($secretkey)) {
            throw new api_exception(get_string('error:secretkey', 'paygw_moyasar'));
        }
    }

    /**
     * Test or live, from the key's prefix; null when it is not a Moyasar secret key.
     *
     * @param string $secretkey
     * @return string|null
     */
    public static function key_mode(string $secretkey): ?string {
        return match (true) {
            str_starts_with($secretkey, 'sk_test_') && strlen($secretkey) > 12 => 'test',
            str_starts_with($secretkey, 'sk_live_') && strlen($secretkey) > 12 => 'live',
            default => null,
        };
    }

    /**
     * An amount in the currency's smallest unit (halalas, fils, cents), as Moyasar expects it.
     *
     * @param float $amount
     * @param string $currency
     * @return int
     */
    public static function minor_units(float $amount, string $currency): int {
        $factor = in_array(strtoupper($currency), self::THOUSANDS, true) ? 1000 : 100;
        return (int) round($amount * $factor);
    }

    /**
     * Back from the smallest unit to the currency's main unit.
     *
     * @param int $amount
     * @param string $currency
     * @return float
     */
    public static function major_units(int $amount, string $currency): float {
        $factor = in_array(strtoupper($currency), self::THOUSANDS, true) ? 1000 : 100;
        return round($amount / $factor, 3);
    }

    /**
     * The body of a new invoice.
     *
     * @param int $amount Smallest unit.
     * @param string $currency
     * @param string $description Shown on Moyasar's page.
     * @param string $callbackurl Moyasar posts the invoice here when it is paid.
     * @param string $returnurl Where the payer comes back to, paid or not.
     * @param array $metadata Kept on the invoice.
     * @return array
     */
    public static function invoice_payload(
        int $amount,
        string $currency,
        string $description,
        string $callbackurl,
        string $returnurl,
        array $metadata
    ): array {
        return [
            'amount' => $amount,
            'currency' => strtoupper($currency),
            'description' => $description,
            'callback_url' => $callbackurl,
            'success_url' => $returnurl,
            'back_url' => $returnurl,
            'metadata' => $metadata,
        ];
    }

    /**
     * Create an invoice: Moyasar's hosted page where the payer chooses mada, a card, Apple Pay or STC Pay.
     *
     * @param array $payload From invoice_payload().
     * @return array The invoice, with at least id and url.
     */
    public function create_invoice(array $payload): array {
        $invoice = $this->request('post', '/invoices', $payload);
        if (empty($invoice['id']) || empty($invoice['url'])) {
            throw new api_exception(get_string('error:api', 'paygw_moyasar', 'no invoice url'));
        }
        return $invoice;
    }

    /**
     * Read an invoice back: the only source of truth for its status.
     *
     * @param string $id
     * @return array
     */
    public function get_invoice(string $id): array {
        if (!preg_match('/^[A-Za-z0-9-]{1,64}$/', $id)) {
            throw new api_exception(get_string('error:api', 'paygw_moyasar', 'bad invoice id'));
        }
        return $this->request('get', '/invoices/' . $id);
    }

    /**
     * One API call.
     *
     * @param string $verb get or post
     * @param string $path
     * @param array|null $body Sent as JSON.
     * @return array The decoded JSON answer.
     */
    private function request(string $verb, string $path, ?array $body = null): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $curl = $this->curl ?? new \curl();
        $curl->setHeader([
            'Authorization: Basic ' . base64_encode($this->secretkey . ':'),
            'Accept: application/json',
            'Content-Type: application/json',
        ]);
        $options = ['CURLOPT_TIMEOUT' => 20, 'CURLOPT_CONNECTTIMEOUT' => 8];
        $raw = $verb === 'post'
            ? $curl->post(self::BASE_URL . $path, json_encode($body), $options)
            : $curl->get(self::BASE_URL . $path, [], $options);
        if ($curl->get_errno()) {
            throw new api_exception(get_string('error:api', 'paygw_moyasar', $curl->error));
        }
        $status = (int) ($curl->get_info()['http_code'] ?? 0);
        $data = json_decode((string) $raw, true);
        if ($status >= 400 || !is_array($data) || isset($data['type']) && str_ends_with((string) $data['type'], '_error')) {
            $why = is_array($data) && !empty($data['message']) ? (string) $data['message'] : "HTTP $status";
            throw new api_exception(get_string('error:api', 'paygw_moyasar', shorten_text($why, 200)));
        }
        return $data;
    }
}
