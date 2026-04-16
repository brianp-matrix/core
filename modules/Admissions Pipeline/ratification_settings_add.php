<?php
/*
Admissions Pipeline — ratification_settings_add.php
Add a new ratification criteria/rule.
*/

use Gibbon\Forms\Form;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\RatificationConfigGateway;
use Gibbon\Module\AdmissionsPipeline\ProgrammeHelper;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/ratification_settings.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs
    ->add(__('Ratification Configuration'), 'ratification_settings.php')
    ->add(__('Add Criteria'));

$form = Form::create('addRatCriteria', $session->get('absoluteURL') . '/modules/Admissions Pipeline/ratification_settings_addProcess.php');
$form->addHiddenValue('address', $session->get('address'));

$form->addRow()->addHeading(__('Ratification Criteria'));

$row = $form->addRow();
    $row->addLabel('name', __('Criteria name'))
        ->description(__('e.g. Minimum GPA, Required subjects, Language proficiency'));
    $row->addTextField('name')->required()->maxLength(120);

$row = $form->addRow();
    $row->addLabel('description', __('Description'));
    $row->addTextArea('description')->setRows(3);

$settingGateway = $container->get(SettingGateway::class);
$programmeOptions = ProgrammeHelper::getOptions($pdo, $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '', $session->get('gibbonSchoolYearID'));
$row = $form->addRow();
    $row->addLabel('programme', __('Programme'))
        ->description(__('Leave blank to apply to all programmes.'));
    $row->addSelect('programme')->fromArray(['' => __('-- All programmes --')] + $programmeOptions);

$row = $form->addRow();
    $row->addLabel('isRequired', __('Required for ratification'));
    $row->addYesNo('isRequired')->selected('Y');

$row = $form->addRow();
    $row->addLabel('sortOrder', __('Sort order'));
    $row->addNumber('sortOrder')->setValue(0)->minimum(0)->maximum(999);

$row = $form->addRow();
    $row->addLabel('active', __('Active'));
    $row->addYesNo('active')->selected('Y');

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit();

echo $form->getOutput();
