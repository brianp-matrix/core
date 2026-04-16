<?php
/*
Admissions Pipeline — interest_forms_edit.php
Edit an interest form's configuration.
*/

use Gibbon\Forms\Form;
use Gibbon\Forms\DatabaseFormFactory;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\ProgrammeHelper;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/interest_forms.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$gibbonFormID = $_GET['gibbonFormID'] ?? '';

$interestForm = $pdo->selectOne(
    "SELECT * FROM gibbonForm WHERE gibbonFormID = :id AND type = 'Interest'",
    ['id' => $gibbonFormID]
);

if (empty($interestForm)) {
    $page->addError(__('Interest form not found.'));
    return;
}

$config = json_decode($interestForm['config'] ?? '{}', true) ?: [];

$page->breadcrumbs
    ->add(__('Manage Interest Forms'), 'interest_forms.php')
    ->add(__('Edit Interest Form'));

$settingGateway = $container->get(SettingGateway::class);
$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$programmeOptions = ProgrammeHelper::getOptions($pdo, $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '', $gibbonSchoolYearID);

$form = Form::create('editInterestForm', $session->get('absoluteURL') . '/modules/Admissions Pipeline/interest_forms_editProcess.php');
$form->setFactory(DatabaseFormFactory::create($pdo));
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('gibbonFormID', $gibbonFormID);

$form->addRow()->addHeading(__('Form Details'));

$row = $form->addRow();
    $row->addLabel('name', __('Form Name'));
    $row->addTextField('name')->required()->maxLength(90)->setValue($interestForm['name']);

$row = $form->addRow();
    $row->addLabel('description', __('Description'));
    $row->addTextArea('description')->setRows(3)->setValue($interestForm['description']);

$row = $form->addRow();
    $row->addLabel('active', __('Active'));
    $row->addYesNo('active')->required()->selected($interestForm['active']);

$row = $form->addRow();
    $row->addLabel('public', __('Public'));
    $row->addYesNo('public')->required()->selected($interestForm['public']);

$form->addRow()->addHeading(__('Configuration'));

$row = $form->addRow();
    $row->addLabel('programme', __('Programme'));
    $row->addSelect('programme')->fromArray(['' => __('-- All Programmes --')] + $programmeOptions)->selected($config['programme'] ?? '');

$row = $form->addRow();
    $row->addLabel('sourceLabel', __('Source Label'));
    $row->addTextField('sourceLabel')->maxLength(120)->setValue($config['sourceLabel'] ?? '');

$row = $form->addRow();
    $row->addLabel('introText', __('Introduction Text'));
    $row->addTextArea('introText')->setRows(3)->setValue($config['introText'] ?? '');

$form->addRow()->addHeading(__('Form Fields'));

$row = $form->addRow();
    $row->addLabel('collectPhone', __('Collect Phone Number'));
    $row->addYesNo('collectPhone')->selected($config['collectPhone'] ?? 'Y');

$row = $form->addRow();
    $row->addLabel('collectDOB', __('Collect Date of Birth'));
    $row->addYesNo('collectDOB')->selected($config['collectDOB'] ?? 'N');

$row = $form->addRow();
    $row->addLabel('collectNationality', __('Collect Nationality'));
    $row->addYesNo('collectNationality')->selected($config['collectNationality'] ?? 'N');

$row = $form->addRow();
    $row->addLabel('collectMessage', __('Collect Message/Notes'));
    $row->addYesNo('collectMessage')->selected($config['collectMessage'] ?? 'Y');

$form->addRow()->addHeading(__('Public Link'));

$publicURL = $session->get('absoluteURL') . '/modules/' . rawurlencode('Admissions Pipeline') . '/interest_form_public.php?gibbonFormID=' . $gibbonFormID;
$row = $form->addRow();
    $row->addLabel('publicURL', __('Public URL'));
    $row->addTextField('publicURL')->setValue($publicURL)->readonly()->setClass('w-full');

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit();

echo $form->getOutput();
