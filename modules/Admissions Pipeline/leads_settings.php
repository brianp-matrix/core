<?php
/*
Admissions Pipeline — leads_settings.php
Admin settings: notification preferences, token access, enquiry form intro.
*/

use Gibbon\Forms\Form;
use Gibbon\Domain\System\SettingGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_settings.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Pipeline Settings'));

$form = Form::create('pipelineSettings', $session->get('absoluteURL') . '/modules/Admissions Pipeline/leads_settingsProcess.php');
$form->addHiddenValue('address', $session->get('address'));

$settingGateway = $container->get(SettingGateway::class);

$form->addRow()->addHeading(__('Programmes'));

$pipelineProgrammes = $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '';
$row = $form->addRow();
    $row->addLabel('pipelineProgrammes', __('Programme list'))
        ->description(__('Comma-separated list of programmes offered (e.g. Primary, Secondary, IB Diploma). These appear as dropdown options on lead forms, the public enquiry form, and document templates. Gibbon courses and existing lead values are also included automatically.'));
    $row->addTextArea('pipelineProgrammes')->setRows(2)->setValue($pipelineProgrammes);

$form->addRow()->addHeading(__('Notification Settings'));

$notifyOwner = $settingGateway->getSettingByScope('Admissions Pipeline', 'notifyOwnerOnEnquiry') ?: 'Y';
$row = $form->addRow();
    $row->addLabel('notifyOwnerOnEnquiry', __('Notify owner on new web enquiry'))
        ->description(__('Send an email to the assigned owner when a new web enquiry is triaged and a lead is created.'));
    $row->addYesNo('notifyOwnerOnEnquiry')->selected($notifyOwner);

$form->addRow()->addHeading(__('Applicant Self-Service'));

$tokenAccess = $settingGateway->getSettingByScope('Admissions Pipeline', 'applicantTokenAccess') ?: 'Y';
$row = $form->addRow();
    $row->addLabel('applicantTokenAccess', __('Enable applicant token access'))
        ->description(__('Allow prospects to view the status of their enquiry via a unique link sent by email. Disable to make the pipeline staff-only.'));
    $row->addYesNo('applicantTokenAccess')->selected($tokenAccess);

$form->addRow()->addHeading(__('Web Enquiry Form'));

$intro = $settingGateway->getSettingByScope('Admissions Pipeline', 'enquiryFormIntro') ?: '';
$row = $form->addRow();
    $row->addLabel('enquiryFormIntro', __('Enquiry form intro text'))
        ->description(__('Shown at the top of the public web enquiry form.'));
    $row->addTextArea('enquiryFormIntro')->setRows(3)->setValue($intro);

$form->addRow()->addHeading(__('Eligibility Settings'));

$eligibilityReviewMode = $settingGateway->getSettingByScope('Admissions Pipeline', 'eligibilityReviewMode') ?: 'self';
$row = $form->addRow();
    $row->addLabel('eligibilityReviewMode', __('Review Mode'))
        ->description(__('self = applicant gets immediate result; admin = all submissions require staff review; spot-check = auto-approve with random flagging.'));
    $row->addSelect('eligibilityReviewMode')->fromArray([
        'self'       => __('Self-assessment (auto-evaluate)'),
        'admin'      => __('Admin review (all submissions)'),
        'spot-check' => __('Spot-check (auto + random flagging)'),
    ])->selected($eligibilityReviewMode);

$spotCheckRate = $settingGateway->getSettingByScope('Admissions Pipeline', 'eligibilitySpotCheckRate') ?: '10';
$row = $form->addRow();
    $row->addLabel('eligibilitySpotCheckRate', __('Spot-check Rate (%)'))
        ->description(__('Percentage of self-assessed submissions randomly flagged for admin review. Only applies in spot-check mode.'));
    $row->addNumber('eligibilitySpotCheckRate')->setValue($spotCheckRate)->minimum(0)->maximum(100);

$autoConvert = $settingGateway->getSettingByScope('Admissions Pipeline', 'eligibilityAutoConvert') ?: 'N';
$row = $form->addRow();
    $row->addLabel('eligibilityAutoConvert', __('Auto-convert Eligible Leads'))
        ->description(__('When enabled, leads that pass eligibility will automatically be converted to a formal application.'));
    $row->addYesNo('eligibilityAutoConvert')->selected($autoConvert);

// Embeddable enquiry form URL
$enquiryURL = $session->get('absoluteURL') . '/modules/Admissions Pipeline/leads_enquiry_public.php';
$form->addRow()->addHeading(__('Public Enquiry Form URL'));
$row = $form->addRow();
    $row->addLabel('_formURL', __('Enquiry form URL'));
    $row->addContent('<code style="font-size:12px;word-break:break-all">' . htmlspecialchars($enquiryURL) . '</code><br><small class="text-gray-500">Link to or embed this URL on your institution website.</small>');

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit();

echo $form->getOutput();
