<?php
/*
Admissions Pipeline — leads_manage_edit.php
*/

use Gibbon\Forms\Form;
use Gibbon\Forms\DatabaseFormFactory;
use Gibbon\Services\Format;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\ProgrammeHelper;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_manage.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$admissionsPipelineLeadID = $_GET['admissionsPipelineLeadID'] ?? '';
$leadGateway = $container->get(LeadGateway::class);
$lead        = $leadGateway->getLeadByID($admissionsPipelineLeadID);

if (empty($lead)) {
    $page->addError(__('Lead not found.'));
    return;
}

$page->breadcrumbs
    ->add(__('Manage Leads'), 'leads_manage.php')
    ->add(Format::name('', $lead['preferredName'], $lead['surname'], 'Student'), 'leads_manage_view.php?admissionsPipelineLeadID=' . $admissionsPipelineLeadID)
    ->add(__('Edit'));

$form = Form::create('editLead', $session->get('absoluteURL') . '/modules/Admissions Pipeline/leads_manage_editProcess.php');
$form->setFactory(DatabaseFormFactory::create($pdo));
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('admissionsPipelineLeadID', $admissionsPipelineLeadID);

$form->addRow()->addHeading(__('Lead Details'));

$row = $form->addRow();
    $row->addLabel('surname', __('Surname'));
    $row->addTextField('surname')->required()->maxLength(60)->setValue($lead['surname']);

$row = $form->addRow();
    $row->addLabel('firstName', __('First name'));
    $row->addTextField('firstName')->maxLength(60)->setValue($lead['firstName']);

$row = $form->addRow();
    $row->addLabel('preferredName', __('Preferred name'));
    $row->addTextField('preferredName')->required()->maxLength(60)->setValue($lead['preferredName']);

$row = $form->addRow();
    $row->addLabel('email', __('Email'));
    $row->addEmail('email')->maxLength(75)->setValue($lead['email']);

$row = $form->addRow();
    $row->addLabel('phone', __('Phone'));
    $row->addTextField('phone')->maxLength(30)->setValue($lead['phone']);

$row = $form->addRow();
    $row->addLabel('dateOfBirth', __('Date of birth'));
    $row->addDate('dateOfBirth')->setValue($lead['dateOfBirth']);

$row = $form->addRow();
    $row->addLabel('nationality', __('Nationality'));
    $row->addTextField('nationality')->maxLength(60)->setValue($lead['nationality']);

$row = $form->addRow();
    $row->addLabel('countryOfResidence', __('Country of residence'));
    $row->addTextField('countryOfResidence')->maxLength(60)->setValue($lead['countryOfResidence']);

$form->addRow()->addHeading(__('Programme & Intake'));

$settingGateway = $container->get(SettingGateway::class);
$programmeOptions = ProgrammeHelper::getOptions($pdo, $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '', $session->get('gibbonSchoolYearID'));

$row = $form->addRow();
    $row->addLabel('programmeInterest', __('Programme of interest'));
    $row->addSelect('programmeInterest')->fromArray(['' => __('-- Select --')] + $programmeOptions)->selected($lead['programmeInterest']);

$row = $form->addRow();
    $row->addLabel('intakeYear', __('Intended intake year'));
    $intakeYears = [];
    $year = (int) substr($session->get('gibbonSchoolYearName'), 0, 4);
    for ($i = -1; $i <= 3; $i++) {
        $label = ($year + $i) . '/' . substr($year + $i + 1, 2);
        $intakeYears[$label] = $label;
    }
    $row->addSelect('intakeYear')->fromArray(['' => __('Select...')] + $intakeYears)->selected($lead['intakeYear']);

$form->addRow()->addHeading(__('Pipeline'));

$row = $form->addRow();
    $row->addLabel('source', __('Source'));
    $row->addSelect('source')->fromArray([
        'Manual Entry' => __('Manual Entry'),
        'Web Enquiry'  => __('Web Enquiry'),
        'Email/Phone'  => __('Email/Phone'),
        'Other'        => __('Other'),
    ])->required()->selected($lead['source']);

$row = $form->addRow();
    $row->addLabel('gibbonPersonIDOwner', __('Assigned to'));
    $row->addSelectStaff('gibbonPersonIDOwner')
        ->placeholder(__('-- Unassigned --'))
        ->selected($lead['gibbonPersonIDOwner'] ?? '');

$form->addRow()->addHeading(__('Notes'));

$row = $form->addRow();
    $row->addLabel('notes', __('Internal notes'));
    $row->addTextArea('notes')->setRows(4)->setValue($lead['notes']);

$row = $form->addRow();
    $row->addLabel('publicNotes', __('Notes for applicant'));
    $row->addTextArea('publicNotes')->setRows(3)->setValue($lead['publicNotes']);

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit();

echo $form->getOutput();
