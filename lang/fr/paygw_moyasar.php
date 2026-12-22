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
 * Strings for paygw_moyasar (French).
 *
 * @package    paygw_moyasar
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['back'] = 'Retour';
$string['callbackurl'] = 'URL de rappel';
$string['callbackurl_help'] = 'Moyasar reçoit cette adresse avec chaque facture : rien à configurer dans le tableau de bord Moyasar. Si vous y ajoutez aussi un webhook payment_paid, utilisez la même adresse.';
$string['canceled'] = 'Ce lien de paiement a expiré ou a été annulé. Rien n\'a été débité.';
$string['checkagain'] = 'Vérifier à nouveau';
$string['error:api'] = 'Moyasar : {$a}';
$string['error:busy'] = 'Ce paiement est en cours de vérification. Réessayez dans un instant.';
$string['error:currency'] = 'Moyasar accepte SAR, AED, BHD, KWD, QAR et USD. Les prix dans d\'autres devises ne peuvent pas être payés avec ce moyen.';
$string['error:generic'] = '{$a}';
$string['error:minimum'] = 'Moyasar exige au moins 1,00 (0,100 en BHD ou KWD) pour un paiement.';
$string['error:owner'] = 'Le paiement a été accepté, mais {$a} n\'a pas pu l\'enregistrer. Contactez l\'administrateur du site.';
$string['error:secretkey'] = 'Saisissez une clé secrète Moyasar. Les clés de test commencent par sk_test_, les clés de production par sk_live_. La clé publique (pk_) ne convient pas ici.';
$string['event:paymentfailed'] = 'Paiement Moyasar échoué ou annulé';
$string['event:paymentreceived'] = 'Paiement Moyasar reçu';
$string['failed'] = 'La dernière tentative n\'a pas abouti. Rien n\'a été débité ; vous pouvez réessayer sur la même page de paiement.';
$string['gatewaydescription'] = 'mada, Visa, Mastercard, Apple Pay et STC Pay, via Moyasar (Arabie saoudite).';
$string['gatewayname'] = 'mada, carte, Apple Pay ou STC Pay (Moyasar)';
$string['method:moyasar'] = 'Payer maintenant';
$string['method:moyasar_help'] = 'mada, Visa, Mastercard, Apple Pay ou STC Pay';
$string['paid'] = 'Paiement reçu. Merci.';
$string['paywith'] = 'Payer avec Moyasar';
$string['pluginname'] = 'Moyasar';
$string['pluginname_desc'] = 'mada, Visa, Mastercard, Apple Pay et STC Pay, via Moyasar (Arabie saoudite).';
$string['privacy:metadata:moyasar'] = 'Pour encaisser un paiement, le montant, la devise, une description de l\'achat et une référence sont envoyés à Moyasar. Le payeur saisit sa carte ou son portefeuille sur la page de Moyasar, pas dans Moodle.';
$string['privacy:metadata:moyasar:amount'] = 'Le montant à payer.';
$string['privacy:metadata:moyasar:description'] = 'Ce qui est payé.';
$string['privacy:metadata:moyasar:metadata'] = 'Une référence à ce paiement dans Moodle.';
$string['privacy:metadata:paygw_moyasar'] = 'Factures Moyasar créées sur ce site.';
$string['privacy:metadata:paygw_moyasar:amount'] = 'Le montant débité.';
$string['privacy:metadata:paygw_moyasar:invoiceid'] = 'L\'identifiant de la facture chez Moyasar.';
$string['privacy:metadata:paygw_moyasar:method'] = 'Toujours Moyasar : le payeur choisit la carte ou le portefeuille sur la page de Moyasar.';
$string['privacy:metadata:paygw_moyasar:status'] = 'Si la facture est en attente, payée, échouée ou annulée.';
$string['privacy:metadata:paygw_moyasar:timecreated'] = 'Quand la facture a été créée.';
$string['privacy:metadata:paygw_moyasar:userid'] = 'La personne qui paie.';
$string['redirectnote'] = 'Vous payez sur la page sécurisée de Moyasar, puis vous revenez ici.';
$string['secretkey'] = 'Clé secrète';
$string['secretkey_help'] = 'Dans Paramètres, Clés API, de votre tableau de bord Moyasar. Une clé de test (sk_test_...) utilise le mode test de Moyasar, sans mouvement d\'argent ; une clé de production (sk_live_...) encaisse de vrais paiements.';
$string['secretsaved'] = 'Enregistré. Laissez vide pour le conserver.';
$string['waiting'] = 'Moyasar n\'a pas encore confirmé ce paiement. Cela prend en général quelques secondes.';
