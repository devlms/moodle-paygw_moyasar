@paygw @paygw_moyasar @javascript
Feature: Set up Moyasar in a payment account
  In order to take course payments through Moyasar
  As an administrator
  I save the secret keys once, and they are never shown again

  Background:
    Given the following "core_payment > payment accounts" exist:
      | name     |
      | Account1 |
    And the following config values are set as admin:
      | paygw_plugins_sortorder | paypal,moyasar |
    And I log in as "admin"
    And I navigate to "Payments > Payment accounts" in site administration
    And I click on "Moyasar" "link" in the "Account1" "table_row"

  @accessibility
  Scenario: Saved secrets stay hidden and are kept when the fields are left empty
    Given I should see "/payment/gateway/moyasar/callback.php"
    And the page should meet accessibility standards
    When I set the following fields to these values:
      | Secret key | sk_test_behat12345 |
      | Enable     | 1                  |
    And I press "Save changes"
    And I click on "Moyasar" "link" in the "Account1" "table_row"
    Then the field "Secret key" matches value ""
    And I press "Save changes"
    And I should see "Moyasar" in the "Account1" "table_row"
    And I should not see "Enter a Moyasar secret key."

  Scenario: A key of the wrong kind is refused with a reason
    When I set the following fields to these values:
      | Secret key | pk_test_behat12345 |
      | Enable     | 1                  |
    And I press "Save changes"
    Then I should see "Enter a Moyasar secret key."
