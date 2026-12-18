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

/**
 * What Moyasar posts back: an invoice to callback_url, or a payment event from a dashboard webhook.
 *
 * The body is never trusted. It only names an invoice; we then read that invoice from Moyasar with our own key.
 * A forged post can therefore make us look again, but never mark anything paid.
 *
 * @package    paygw_moyasar
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class callback {
    /**
     * Handle one post and say which HTTP status to answer.
     *
     * @param string $body The raw request body.
     * @return int 200, 400 or 503
     */
    public static function handle(string $body): int {
        $data = json_decode($body, true);
        if (!is_array($data)) {
            return 400;
        }
        // An invoice callback carries the invoice itself; a payment webhook names it in data.invoice_id.
        $invoiceid = (string) ($data['data']['invoice_id'] ?? ($data['id'] ?? ''));
        if ($invoiceid === '') {
            return 400;
        }
        $row = checkout_manager::find($invoiceid);
        if (!$row) {
            // Not ours (another site on the same Moyasar account): acknowledge so Moyasar stops retrying.
            return 200;
        }
        try {
            checkout_manager::sync((int) $row->id);
        } catch (\moodle_exception $e) {
            // Moyasar retries when it does not get a 2xx.
            return 503;
        }
        return 200;
    }
}
