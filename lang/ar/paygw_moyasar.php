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
 * Strings for paygw_moyasar (Arabic).
 *
 * @package    paygw_moyasar
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['back'] = 'رجوع';
$string['callbackurl'] = 'رابط الاستدعاء';
$string['callbackurl_help'] = 'يُرسَل هذا العنوان إلى ميسر مع كل فاتورة، فلا حاجة لإعداد شيء في لوحة تحكم ميسر. إذا أضفت هناك أيضًا Webhook للحدث payment_paid فاستخدم العنوان نفسه.';
$string['canceled'] = 'انتهت صلاحية رابط الدفع هذا أو أُلغي. لم يُخصم أي مبلغ.';
$string['checkagain'] = 'تحقق مرة أخرى';
$string['error:api'] = 'ميسر: {$a}';
$string['error:busy'] = 'يجري التحقق من هذا الدفع الآن. حاول مرة أخرى بعد لحظات.';
$string['error:currency'] = 'يقبل ميسر الريال السعودي والدرهم الإماراتي والدينار البحريني والدينار الكويتي والريال القطري والدولار الأمريكي فقط. لا يمكن دفع الأسعار بعملات أخرى عبره.';
$string['error:generic'] = '{$a}';
$string['error:minimum'] = 'يحتاج ميسر إلى 1.00 على الأقل (0.100 بالدينار البحريني أو الكويتي) لقبول الدفع.';
$string['error:owner'] = 'تمت عملية الدفع، لكن {$a} لم يتمكن من تسجيلها. تواصل مع مدير الموقع.';
$string['error:secretkey'] = 'أدخل المفتاح السري لميسر. مفاتيح الاختبار تبدأ بـ sk_test_ ومفاتيح التشغيل بـ sk_live_. المفتاح العام (pk_) لا يصلح هنا.';
$string['event:paymentfailed'] = 'فشل الدفع عبر ميسر أو أُلغي';
$string['event:paymentreceived'] = 'تم استلام الدفع عبر ميسر';
$string['failed'] = 'لم تنجح المحاولة الأخيرة. لم يُخصم أي مبلغ، ويمكنك المحاولة مجددًا من صفحة الدفع نفسها.';
$string['gatewaydescription'] = 'مدى وفيزا وماستركارد وApple Pay وSTC Pay عبر ميسر (المملكة العربية السعودية).';
$string['gatewayname'] = 'مدى أو بطاقة أو Apple Pay أو STC Pay (ميسر)';
$string['method:moyasar'] = 'ادفع الآن';
$string['method:moyasar_help'] = 'مدى أو فيزا أو ماستركارد أو Apple Pay أو STC Pay';
$string['paid'] = 'تم استلام الدفع. شكرًا لك.';
$string['paywith'] = 'الدفع عبر ميسر';
$string['pluginname'] = 'ميسر';
$string['pluginname_desc'] = 'مدى وفيزا وماستركارد وApple Pay وSTC Pay عبر ميسر (المملكة العربية السعودية).';
$string['privacy:metadata:moyasar'] = 'لإتمام الدفع تُرسَل إلى ميسر قيمة المبلغ والعملة ووصف لما يُدفع مقابله ورقم مرجعي. يُدخل الدافع بيانات بطاقته أو محفظته في صفحة ميسر وليس في Moodle.';
$string['privacy:metadata:moyasar:amount'] = 'المبلغ المطلوب دفعه.';
$string['privacy:metadata:moyasar:description'] = 'ما يُدفع مقابله.';
$string['privacy:metadata:moyasar:metadata'] = 'رقم مرجعي لهذا الدفع في Moodle.';
$string['privacy:metadata:paygw_moyasar'] = 'فواتير ميسر التي أُنشئت على هذا الموقع.';
$string['privacy:metadata:paygw_moyasar:amount'] = 'المبلغ المخصوم.';
$string['privacy:metadata:paygw_moyasar:invoiceid'] = 'رقم الفاتورة لدى ميسر.';
$string['privacy:metadata:paygw_moyasar:method'] = 'دائمًا ميسر: يختار الدافع البطاقة أو المحفظة في صفحة ميسر.';
$string['privacy:metadata:paygw_moyasar:status'] = 'حالة الفاتورة: قيد الانتظار أو مدفوعة أو فاشلة أو ملغاة.';
$string['privacy:metadata:paygw_moyasar:timecreated'] = 'وقت إنشاء الفاتورة.';
$string['privacy:metadata:paygw_moyasar:userid'] = 'الشخص الذي يدفع.';
$string['redirectnote'] = 'تدفع في صفحة ميسر الآمنة ثم تعود إلى هنا.';
$string['secretkey'] = 'المفتاح السري';
$string['secretkey_help'] = 'من الإعدادات ثم مفاتيح API في لوحة تحكم ميسر. مفتاح الاختبار (sk_test_...) يستخدم وضع الاختبار لدى ميسر دون نقل أي أموال، ومفتاح التشغيل (sk_live_...) يقبل مدفوعات حقيقية.';
$string['secretsaved'] = 'محفوظ. اتركه فارغًا للاحتفاظ به.';
$string['waiting'] = 'لم يؤكد ميسر هذا الدفع بعد. يستغرق ذلك عادة بضع ثوانٍ.';
