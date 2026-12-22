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

use paygw_moyasar\api\client;

#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_moyasar\local\checkout_manager::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_moyasar\local\callback::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_moyasar\api\client::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_moyasar\gateway::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_moyasar\event\payment_received::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_moyasar\event\payment_failed::class)]
/**
 * Invoices from start to delivery, with Moyasar's answers mocked.
 *
 * @package    paygw_moyasar
 * @category   test
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \paygw_moyasar\local\checkout_manager
 * @covers     \paygw_moyasar\local\callback
 * @covers     \paygw_moyasar\api\client
 * @covers     \paygw_moyasar\gateway
 * @covers     \paygw_moyasar\event\payment_received
 * @covers     \paygw_moyasar\event\payment_failed
 */
final class checkout_manager_test extends \advanced_testcase {
    /** @var string Test secret key. */
    private const KEY = 'sk_test_0123456789abcdef';
    /** @var string An invoice id as Moyasar writes them. */
    private const INV = '0c4e1b2a-5d3f-4e6a-9b8c-7d1e2f3a4b5c';
    /** @var \stdClass */
    private \stdClass $course;
    /** @var \stdClass */
    private \stdClass $student;
    /** @var int */
    private int $accountid;

    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        require_once($CFG->libdir . '/filelib.php');
        set_config('enrol_plugins_enabled', 'manual,fee');
        \core\plugininfo\paygw::enable_plugin('moyasar', 1);
        $gen = $this->getDataGenerator();
        $account = $gen->get_plugin_generator('core_payment')->create_payment_account();
        $this->accountid = (int) $account->get('id');
        \core_payment\helper::save_payment_gateway((object) ['accountid' => $this->accountid, 'gateway' => 'moyasar',
            'enabled' => 1, 'config' => json_encode(['secretkey' => self::KEY])]);
        $this->course = $gen->create_course();
        $this->student = $gen->create_user();
        $this->setUser($this->student);
        checkout_manager::$curl = null;
    }

    /**
     * An enrol_fee instance on the course at this price.
     *
     * @param float $cost
     * @param string $currency
     * @return int The instance id.
     */
    private function priced(float $cost, string $currency): int {
        global $DB;
        $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student']);
        return (int) enrol_get_plugin('fee')->add_instance($this->course, [
            'cost' => $cost, 'currency' => $currency, 'customint1' => $this->accountid, 'roleid' => $studentrole,
        ]);
    }

    /**
     * A curl that answers with these bodies in order.
     *
     * @param array ...$answers Decoded JSON answers.
     */
    private function answers(array ...$answers): void {
        // Moodle's mock is a stack (array_pop): push the last answer first so they come back in order.
        foreach (array_reverse($answers) as $answer) {
            \curl::mock_response(json_encode($answer));
        }
    }

    /**
     * Start an invoice for the student and return its row.
     *
     * @param int $instanceid
     * @return \stdClass
     */
    private function started(int $instanceid): \stdClass {
        global $DB;
        $this->answers(['id' => self::INV, 'status' => 'initiated', 'url' => 'https://checkout.moyasar.com/invoices/' . self::INV]);
        $url = checkout_manager::start('enrol_fee', 'fee', $instanceid, (int) $this->student->id, 'moyasar', 'Physics');
        $this->assertSame('https://checkout.moyasar.com/invoices/' . self::INV, $url);
        return $DB->get_record('paygw_moyasar', ['invoiceid' => self::INV], '*', MUST_EXIST);
    }

    public function test_amounts_go_to_moyasar_in_the_smallest_unit(): void {
        $this->assertSame(15025, client::minor_units(150.25, 'SAR'));
        $this->assertSame(12345, client::minor_units(12.345, 'KWD'), 'Kuwaiti dinars have 1000 fils.');
        $this->assertSame(7500, client::minor_units(7.5, 'BHD'));
        $this->assertSame(150.25, client::major_units(15025, 'SAR'));
        $this->assertSame(12.345, client::major_units(12345, 'KWD'));
        $row = $this->started($this->priced(150.25, 'SAR'));
        $this->assertSame(checkout_manager::PENDING, $row->status);
        $this->assertEquals(15025, $row->amount);
        $this->assertSame('SAR', $row->currency);
        $this->assertSame(checkout_manager::SELF, $row->owner);
    }

    public function test_the_invoice_request_carries_what_moyasar_needs(): void {
        $cb = 'https://lms.example/cb';
        $body = client::invoice_payload(15025, 'SAR', 'Physics', $cb, 'https://lms.example/ok', ['row' => '7']);
        $this->assertSame([
            'amount' => 15025,
            'currency' => 'SAR',
            'description' => 'Physics',
            'callback_url' => 'https://lms.example/cb',
            'success_url' => 'https://lms.example/ok',
            'back_url' => 'https://lms.example/ok',
            'metadata' => ['row' => '7'],
        ], $body);
    }

    public function test_a_paid_invoice_enrols_the_student_once(): void {
        global $DB;
        $row = $this->started($this->priced(150.25, 'SAR'));
        $this->answers(['id' => self::INV, 'status' => 'paid', 'amount' => 15025, 'currency' => 'SAR']);
        $sink = $this->redirectEvents();
        $after = checkout_manager::sync((int) $row->id);
        $received = array_values(array_filter($sink->get_events(), fn($e) => $e instanceof \paygw_moyasar\event\payment_received));
        $sink->close();
        $this->assertCount(1, $received);
        $this->assertEquals(150.25, $received[0]->other['amount']);
        $this->assertNotEmpty($received[0]->get_description());
        $this->assertSame(checkout_manager::PAID, $after->status);
        $this->assertTrue(is_enrolled(\context_course::instance($this->course->id), $this->student));
        $payment = $DB->get_record('payments', ['id' => $after->paymentid], '*', MUST_EXIST);
        $this->assertSame('moyasar', $payment->gateway);
        $this->assertSame('SAR', $payment->currency);
        $this->assertEquals(150.25, $payment->amount);
        // A second callback or return visit changes nothing and asks Moyasar nothing.
        checkout_manager::sync((int) $row->id);
        $this->assertSame(1, $DB->count_records('payments'));
    }

    public function test_a_different_amount_or_currency_is_not_delivered(): void {
        $row = $this->started($this->priced(150.25, 'SAR'));
        $this->answers(['id' => self::INV, 'status' => 'paid', 'amount' => 100, 'currency' => 'SAR']);
        $this->assertSame(checkout_manager::FAILED, checkout_manager::sync((int) $row->id)->status);
        $this->assertDebuggingCalled();
        $this->answers(['id' => self::INV, 'status' => 'paid', 'amount' => 15025, 'currency' => 'USD']);
        $this->assertSame(checkout_manager::FAILED, checkout_manager::sync((int) $row->id)->status);
        $this->assertDebuggingCalled();
        $this->assertFalse(is_enrolled(\context_course::instance($this->course->id), $this->student));
    }

    public function test_a_failed_attempt_can_still_be_paid_later(): void {
        $row = $this->started($this->priced(150.25, 'SAR'));
        $this->answers(['id' => self::INV, 'status' => 'initiated']);
        $this->assertSame(checkout_manager::PENDING, checkout_manager::sync((int) $row->id)->status);
        $this->answers(['id' => self::INV, 'status' => 'failed']);
        $this->assertSame(checkout_manager::FAILED, checkout_manager::sync((int) $row->id)->status);
        // The payer tried another card on the same invoice page.
        $this->answers(['id' => self::INV, 'status' => 'paid', 'amount' => 15025, 'currency' => 'SAR']);
        $this->assertSame(checkout_manager::PAID, checkout_manager::sync((int) $row->id)->status);
        $this->assertTrue(is_enrolled(\context_course::instance($this->course->id), $this->student));
    }

    public function test_expired_and_canceled_invoices_are_closed(): void {
        $row = $this->started($this->priced(150.25, 'SAR'));
        $this->answers(['id' => self::INV, 'status' => 'expired']);
        $this->assertSame(checkout_manager::CANCELED, checkout_manager::sync((int) $row->id)->status);
        // Closed for good: Moyasar is not asked again.
        $this->assertSame(checkout_manager::CANCELED, checkout_manager::sync((int) $row->id)->status);
    }

    public function test_unsupported_currency_and_too_small_amounts_are_refused(): void {
        try {
            checkout_manager::start('enrol_fee', 'fee', $this->priced(10, 'EUR'), (int) $this->student->id, 'moyasar', 'x');
            $this->fail('Started an invoice in euros');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:currency', $e->errorcode);
        }
        try {
            checkout_manager::start('enrol_fee', 'fee', $this->priced(0.5, 'SAR'), (int) $this->student->id, 'moyasar', 'x');
            $this->fail('Started an invoice under 1 riyal');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:minimum', $e->errorcode);
        }
    }

    public function test_callback_only_makes_us_read_the_invoice_again(): void {
        $row = $this->started($this->priced(150.25, 'SAR'));
        $this->assertSame(400, callback::handle('not json'));
        $unknown = json_encode(['id' => 'someone-elses-invoice']);
        $this->assertSame(200, callback::handle($unknown), 'Unknown invoices are acknowledged.');
        // A forged "paid" body does nothing: Moyasar itself still says initiated.
        $this->answers(['id' => self::INV, 'status' => 'initiated']);
        $this->assertSame(200, callback::handle(json_encode(['id' => self::INV, 'status' => 'paid'])));
        $this->assertSame(checkout_manager::PENDING, checkout_manager::find(self::INV)->status);
        // A payment webhook names the invoice in data.invoice_id.
        $this->answers(['id' => self::INV, 'status' => 'paid', 'amount' => 15025, 'currency' => 'SAR']);
        $this->assertSame(200, callback::handle(json_encode(['type' => 'payment_paid', 'data' => ['invoice_id' => self::INV]])));
        $this->assertSame(checkout_manager::PAID, checkout_manager::find(self::INV)->status);
        $this->assertNotEmpty($row);
    }

    public function test_client_keys_ids_and_errors(): void {
        $this->assertSame('test', client::key_mode(self::KEY));
        $this->assertSame('live', client::key_mode('sk_live_0123456789abcdef'));
        $this->assertNull(client::key_mode('pk_test_0123456789abcdef'), 'A publishable key cannot read invoices.');
        $this->assertNull(client::key_mode('sk_test_'));
        $client = new client(self::KEY, new \curl());
        try {
            $client->get_invoice('bad id!');
            $this->fail('Accepted a malformed id');
        } catch (\paygw_moyasar\api\api_exception $e) {
            $this->assertStringContainsString('bad invoice id', $e->getMessage());
        }
        \curl::mock_response(json_encode(['type' => 'invalid_request_error', 'message' => 'Amount must be at least 100']));
        try {
            $client->create_invoice(client::invoice_payload(50, 'SAR', 'x', 'https://a/cb', 'https://a/ok', []));
            $this->fail('No invoice id or url, yet no error');
        } catch (\paygw_moyasar\api\api_exception $e) {
            $this->assertSame('Moyasar: Amount must be at least 100', $e->getMessage(), 'What the payer reads.');
        }
        $this->assertSame(['AED', 'BHD', 'KWD', 'QAR', 'SAR', 'USD'], \paygw_moyasar\gateway::get_supported_currencies());
    }

    public function test_through_the_hub_the_hub_saves_and_delivers(): void {
        global $DB;
        if (!class_exists(\paygw_payhub\hub::class)) {
            $this->markTestSkipped('The payment hub is not installed.');
        }
        $instanceid = $this->priced(150.25, 'SAR');
        \core\plugininfo\paygw::enable_plugin('payhub', 1);
        \core_payment\helper::save_payment_gateway((object) ['accountid' => $this->accountid, 'gateway' => 'payhub',
            'enabled' => 1, 'config' => json_encode(['use_moyasar' => 1])]);
        $this->answers(['id' => self::INV, 'url' => 'https://checkout.moyasar.com/invoices/' . self::INV]);
        $url = \paygw_payhub\hub::start('enrol_fee', 'fee', $instanceid, (int) $this->student->id, 'moyasar', 'moyasar', 'Physics');
        $this->assertSame('https://checkout.moyasar.com/invoices/' . self::INV, $url);
        $row = checkout_manager::find(self::INV);
        $this->assertSame('paygw_payhub', $row->owner);
        $this->answers(['id' => self::INV, 'status' => 'paid', 'amount' => 15025, 'currency' => 'SAR']);
        $after = checkout_manager::sync((int) $row->id);
        $this->assertSame(checkout_manager::PAID, $after->status);
        $this->assertTrue(is_enrolled(\context_course::instance($this->course->id), $this->student));
        $this->assertSame('paid', $DB->get_field('paygw_payhub', 'status', ['reference' => $row->reference]));
    }
}
