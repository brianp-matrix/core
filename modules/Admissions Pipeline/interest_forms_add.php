<?php
/*
Admissions Pipeline — interest_forms_add.php
Create a new interest form.
*/

use Gibbon\Forms\Form;
use Gibbon\Forms\DatabaseFormFactory;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\ProgrammeHelper;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/interest_forms.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs
    ->add(__('Manage Interest Forms'), 'interest_forms.php')
    ->add(__('Add Interest Form'));

$settingGateway = $container->get(SettingGateway::class);
$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$programmeOptions = ProgrammeHelper::getOptions($pdo, $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '', $gibbonSchoolYearID);

$form = Form::create('addInterestForm', $session->get('absoluteURL') . '/modules/Admissions Pipeline/interest_forms_addProcess.php');
$form->setFactory(DatabaseFormFactory::create($pdo));
$form->addHiddenValue('address', $session->get('address'));

$form->addRow()->addHeading(__('Form Details'));

$row = $form->addRow();
    $row->addLabel('name', __('Form Name'))->description(__('A descriptive name for this interest form.'));
    $row->addTextField('name')->required()->maxLength(90);

$row = $form->addRow();
    $row->addLabel('description', __('Description'));
    $row->addTextArea('description')->setRows(3);

$row = $form->addRow();
    $row->addLabel('active', __('Active'));
    $row->addYesNo('active')->required()->selected('Y');

$row = $form->addRow();
    $row->addLabel('public', __('Public'))->description(__('Should this form be publicly accessible without login?'));
    $row->addYesNo('public')->required()->selected('Y');

$form->addRow()->addHeading(__('Configuration'));

$row = $form->addRow();
    $row->addLabel('programme', __('Programme'))->description(__('Leave blank to accept interest for all programmes.'));
    $row->addSelect('programme')->fromArray(['' => __('-- All Programmes --')] + $programmeOptions);

$row = $form->addRow();
    $row->addLabel('sourceLabel', __('Source Label'))->description(__('Label to identify leads from this form (e.g. "Open Day 2026", "Partner Website").'));
    $row->addTextField('sourceLabel')->maxLength(120);

$row = $form->addRow();
    $row->addLabel('introText', __('Introduction Text'))->description(__('Shown at the top of the public form.'));
    $row->addTextArea('introText')->setRows(3);

$form->addRow()->addHeading(__('Form Fields'));

$row = $form->addRow();
    $row->addLabel('collectPhone', __('Collect Phone Number'));
    $row->addYesNo('collectPhone')->selected('Y');

$row = $form->addRow();
    $row->addLabel('collectDOB', __('Collect Date of Birth'));
    $row->addYesNo('collectDOB')->selected('N');

$row = $form->addRow();
    $row->addLabel('collectNationality', __('Collect Nationality'));
    $row->addYesNo('collectNationality')->selected('N');

$row = $form->addRow();
    $row->addLabel('collectMessage', __('Collect Message/Notes'));
    $row->addYesNo('collectMessage')->selected('Y');

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit();

echo $form->getOutput();
