<?php
/*
Admissions Pipeline — leads_manage_add.php
Staff form to manually add a new lead.
*/

use Gibbon\Forms\Form;
use Gibbon\Forms\DatabaseFormFactory;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\ProgrammeHelper;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_manage_add.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');

$page->breadcrumbs
    ->add(__('Manage Leads'), 'leads_manage.php')
    ->add(__('Add Lead'));

$form = Form::create('addLead', $session->get('absoluteURL') . '/modules/Admissions Pipeline/leads_manage_addProcess.php');
$form->setFactory(DatabaseFormFactory::create($pdo));
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('gibbonSchoolYearID', $gibbonSchoolYearID);

$form->addRow()->addHeading(__('Lead Details'));

$row = $form->addRow();
    $row->addLabel('surname', __('Surname'))->description(__('Family name.'));
    $row->addTextField('surname')->required()->maxLength(60);

$row = $form->addRow();
    $row->addLabel('firstName', __('First name'));
    $row->addTextField('firstName')->maxLength(60);

$row = $form->addRow();
    $row->addLabel('preferredName', __('Preferred name'));
    $row->addTextField('preferredName')->required()->maxLength(60);

$row = $form->addRow();
    $row->addLabel('email', __('Email'));
    $row->addEmail('email')->maxLength(75);

$row = $form->addRow();
    $row->addLabel('phone', __('Phone'));
    $row->addTextField('phone')->maxLength(30);

$row = $form->addRow();
    $row->addLabel('dateOfBirth', __('Date of birth'));
    $row->addDate('dateOfBirth');

$row = $form->addRow();
    $row->addLabel('nationality', __('Nationality'));
    $row->addTextField('nationality')->maxLength(60);

$row = $form->addRow();
    $row->addLabel('countryOfResidence', __('Country of residence'));
    $row->addTextField('countryOfResidence')->maxLength(60);

$form->addRow()->addHeading(__('Programme & Intake'));

$settingGateway = $container->get(SettingGateway::class);
$programmeOptions = ProgrammeHelper::getOptions($pdo, $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '', $gibbonSchoolYearID);

$row = $form->addRow();
    $row->addLabel('programmeInterest', __('Programme of interest'));
    $row->addSelect('programmeInterest')->fromArray(['' => __('-- Select --')] + $programmeOptions);

$row = $form->addRow();
    $row->addLabel('intakeYear', __('Intended intake year'));
    $intakeYears = [];
    $year = (int) substr($session->get('gibbonSchoolYearName'), 0, 4);
    for ($i = 0; $i <= 3; $i++) {
        $label = ($year + $i) . '/' . substr($year + $i + 1, 2);
        $intakeYears[$label] = $label;
    }
    $row->addSelect('intakeYear')->fromArray(['' => __('Select...')] + $intakeYears);

$form->addRow()->addHeading(__('Pipeline'));

$row = $form->addRow();
    $row->addLabel('status', __('Status'));
    $row->addSelect('status')->fromArray([
        'New'                 => __('New'),
        'Contacted'           => __('Contacted'),
        'Interested'          => __('Interested'),
        'Eligibility Pending' => __('Eligibility Pending'),
        'Eligible'            => __('Eligible'),
        'Visit/Interview'     => __('Visit/Interview'),
    ])->required()->selected('New');

$row = $form->addRow();
    $row->addLabel('source', __('Source'));
    $row->addSelect('source')->fromArray([
        'Manual Entry'  => __('Manual Entry'),
        'Web Enquiry'   => __('Web Enquiry'),
        'Interest Form' => __('Interest Form'),
        'Email/Phone'   => __('Email/Phone'),
        'Other'         => __('Other'),
    ])->required()->selected('Manual Entry');

$row = $form->addRow();
    $row->addLabel('gibbonPersonIDOwner', __('Assigned to'));
    $row->addSelectStaff('gibbonPersonIDOwner')->placeholder(__('-- Unassigned --'));

$form->addRow()->addHeading(__('Notes'));

$row = $form->addRow();
    $row->addLabel('notes', __('Internal notes'))->description(__('Visible to staff only.'));
    $row->addTextArea('notes')->setRows(4);

$row = $form->addRow();
    $row->addLabel('publicNotes', __('Notes for applicant'))->description(__('Visible to applicant in self-service view.'));
    $row->addTextArea('publicNotes')->setRows(3);

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit();

echo $form->getOutput();
