<?php
/*
Admissions Pipeline — leads_convert.php
Converts a pipeline lead into a formal Gibbon Admissions application.
Pre-fills the application with data from the lead record.
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_convert.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$admissionsPipelineLeadID = $_GET['admissionsPipelineLeadID'] ?? '';

if (empty($admissionsPipelineLeadID)) {
    $page->addError(__('No lead specified.'));
    return;
}

$leadGateway = $container->get(LeadGateway::class);
$lead        = $leadGateway->getLeadByID($admissionsPipelineLeadID);

if (empty($lead)) {
    $page->addError(__('Lead not found.'));
    return;
}

if (!empty($lead['gibbonAdmissionsApplicationID'])) {
    $page->addWarning(__('This lead has already been converted to a formal application.'));
}

$page->breadcrumbs
    ->add(__('Manage Leads'), 'leads_manage.php')
    ->add(Format::name('', $lead['preferredName'], $lead['surname'], 'Student'), 'leads_manage_view.php?admissionsPipelineLeadID=' . $admissionsPipelineLeadID)
    ->add(__('Convert to Application'));

// Look up available admissions forms from gibbonFormGroup or gibbonAdmissionsAccount
// For v30/v31 Gibbon, we redirect into the core Admissions module, pre-populating via GET params.
// The core admissions URL accepts gibbonFormGroupID; we show a selector then redirect.

$page->addMessage(
    __('Converting this lead will create a formal Gibbon Admissions application pre-filled with the lead\'s details. '
     . 'The lead status will be updated to Applied and a link to the application will be stored.')
);

$form = Form::create('convertLead', $session->get('absoluteURL') . '/modules/Admissions Pipeline/leads_convertProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('admissionsPipelineLeadID', $admissionsPipelineLeadID);

$form->addRow()->addHeading(__('Confirm Conversion'));

// Show lead summary read-only
$row = $form->addRow();
    $row->addLabel('_name', __('Name'));
    $row->addContent(Format::name('', $lead['preferredName'], $lead['surname'], 'Student'));

$row = $form->addRow();
    $row->addLabel('_email', __('Email'));
    $row->addContent(htmlspecialchars($lead['email']));

$row = $form->addRow();
    $row->addLabel('_programme', __('Programme'));
    $row->addContent(htmlspecialchars($lead['programmeInterest']));

// Select the form group (intake cohort) — optional, can be assigned at enrolment
$formGroups = $pdo->select(
    "SELECT gibbonFormGroupID, name FROM gibbonFormGroup
     WHERE gibbonSchoolYearID = :yr ORDER BY name",
    ['yr' => $session->get('gibbonSchoolYearID')]
)->fetchAll(\PDO::FETCH_KEY_PAIR);

if (!empty($formGroups)) {
    // Auto-suggest a form group based on programme prefix
    $suggestedID = '';
    $programmePrefix = strtolower(substr($lead['programmeInterest'] ?? '', 0, 4));
    $prefixMap = [
        'full' => 'FT-',
        'part' => 'PT-',
        'acce' => 'APT-',
        'post' => 'PostGrad-',
        'micr' => 'Micro-',
        'shor' => 'Short-',
    ];
    $matchPrefix = $prefixMap[$programmePrefix] ?? '';
    if ($matchPrefix) {
        foreach ($formGroups as $fgID => $fgName) {
            if (stripos($fgName, $matchPrefix) === 0) {
                $suggestedID = $fgID;
                break;
            }
        }
    }

    $row = $form->addRow();
        $row->addLabel('gibbonFormGroupID', __('Intake cohort (form group)'))
            ->description(__('Optional. Auto-suggested based on programme. Can also be assigned at enrolment.'));
        $row->addSelect('gibbonFormGroupID')->fromArray(['' => __('-- None --')] + $formGroups)->selected($suggestedID);
}

$row = $form->addRow();
    $row->addLabel('conversionNote', __('Conversion note (optional)'));
    $row->addTextField('conversionNote')->maxLength(255);

$row = $form->addRow();
    $row->addSubmit(__('Convert to Application'));

echo $form->getOutput();
