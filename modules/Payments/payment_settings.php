<?php
use Gibbon\Forms\Form;
use Gibbon\Domain\System\SettingGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Payments/payment_settings.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$page->breadcrumbs->add(__('Payment Settings'));
$page->return->addReturns(['success0' => __('Settings saved successfully.')]);

$settingGateway = $container->get(SettingGateway::class);

$form = Form::create('paymentSettings', $session->get('absoluteURL') . '/modules/Payments/payment_settingsProcess.php');
$form->setTitle(__('Stripe Configuration'));
$form->addHiddenValue('address', $session->get('address'));

$row = $form->addRow();
    $row->addLabel('stripePublishableKey', __('Publishable Key'))->description('pk_test_... or pk_live_...');
    $row->addTextField('stripePublishableKey')->setValue($settingGateway->getSettingByScope('Payments', 'stripePublishableKey'))->maxLength(255);

$row = $form->addRow();
    $row->addLabel('stripeSecretKey', __('Secret Key'))->description('sk_test_... or sk_live_...');
    $row->addTextField('stripeSecretKey')->setValue($settingGateway->getSettingByScope('Payments', 'stripeSecretKey'))->maxLength(255);

$row = $form->addRow();
    $row->addLabel('stripeWebhookSecret', __('Webhook Secret'))->description('whsec_...');
    $row->addTextField('stripeWebhookSecret')->setValue($settingGateway->getSettingByScope('Payments', 'stripeWebhookSecret'))->maxLength(255);

$row = $form->addRow();
    $row->addLabel('currency', __('Currency'))->description(__('ISO 4217 code (e.g. EUR, GBP, USD)'));
    $row->addTextField('currency')->setValue($settingGateway->getSettingByScope('Payments', 'currency') ?: 'EUR')->maxLength(3);

$row = $form->addRow();
    $row->addLabel('paymentEmailNotify', __('Email on Payment'));
    $row->addYesNo('paymentEmailNotify')->selected($settingGateway->getSettingByScope('Payments', 'paymentEmailNotify') ?: 'Y');

$webhookURL = $session->get('absoluteURL') . '/modules/Payments/payment_webhook.php';
$form->addRow()->addContent('<div class="p-3 bg-gray-50 border rounded text-sm mt-4"><strong>' . __('Webhook URL for Stripe:') . '</strong><br><code>' . htmlspecialchars($webhookURL) . '</code><br><br>' . __('In your Stripe Dashboard, add this URL as a webhook endpoint listening for:') . '<br><code>checkout.session.completed, checkout.session.expired, charge.refunded</code></div>');

$row = $form->addRow();
    $row->addSubmit();

echo $form->getOutput();
