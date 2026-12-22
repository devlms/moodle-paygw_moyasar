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

#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_moyasar\gateway::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_moyasar\form\secret_element::class)]
/**
 * The account form keeps saved secrets on the server.
 *
 * @package    paygw_moyasar
 * @category   test
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \paygw_moyasar\gateway
 * @covers     \paygw_moyasar\form\secret_element
 */
final class gateway_form_test extends \advanced_testcase {
    public function test_saved_secrets_stay_on_the_server_and_are_kept_when_left_empty(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $account = $this->getDataGenerator()->get_plugin_generator('core_payment')->create_payment_account();
        \core_payment\helper::save_payment_gateway((object) [
            'accountid' => $account->get('id'),
            'gateway' => 'moyasar',
            'enabled' => 1,
            'config' => json_encode(['secretkey' => 'sk_test_savedkey1234']),
        ]);
        $gateway = (new \core_payment\account($account->get('id')))->get_gateways(false)['moyasar'];
        $html = (new \core_payment\form\account_gateway(null, ['persistent' => $gateway]))->render();
        $this->assertStringContainsString('name="secretkey"', $html);
        $this->assertStringNotContainsString('sk_test_savedkey1234', $html);

        // Moodle checks the session key of a submitted form in the request, not in the data handed to the form.
        $_POST['sesskey'] = sesskey();
        $submit = fn(array $fields) => (new \core_payment\form\account_gateway(
            null,
            ['persistent' => $gateway],
            'post',
            '',
            null,
            true,
            $fields + ['enabled' => 1, 'secretkey' => ''] + [
                'id' => $gateway->get('id'),
                'accountid' => $account->get('id'),
                'gateway' => 'moyasar',
                'sesskey' => sesskey(),
                '_qf__core_payment_form_account_gateway' => 1,
            ]
        ))->get_data();
        $kept = json_decode($submit([])->config, true);
        $this->assertSame('sk_test_savedkey1234', $kept['secretkey']);
        $changed = json_decode($submit(['secretkey' => 'sk_live_newkey12345'])->config, true);
        $this->assertSame('sk_live_newkey12345', $changed['secretkey']);
        $this->assertNull($submit(['secretkey' => 'pk_test_wrongkey1234']), 'A value of the wrong kind is refused.');
        unset($_POST['sesskey']);
    }
}
