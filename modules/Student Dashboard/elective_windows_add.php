<?php
/*
Student Dashboard — elective_windows_add.php
Admin: create a new elective selection window.
*/

use Gibbon\Forms\Form;
use Gibbon\Forms\DatabaseFormFactory;
use Gibbon\Domain\System\SettingGateway;


if (!isActionAccessible($guid, $connection2, '/modules/Student Dashboard/elective_windows.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs
    ->add(__('Elective Selection Windows'), 'elective_windows.php')
    ->add(__('Add Window'));

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$settingGateway = $container->get(SettingGateway::class);
$programmeOptions = array_combine($programmes = array_filter(array_map('trim', explode(',', $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: ''))), $programmes);

// Get terms for current year
$terms = $pdo->select(
    "SELECT gibbonSchoolYearTermID AS value, name FROM gibbonSchoolYearTerm WHERE gibbonSchoolYearID = :y ORDER BY sequenceNumber",
    ['y' => $gibbonSchoolYearID]
)->fetchAll(\PDO::FETCH_KEY_PAIR);

$form = Form::create('addWindow', $session->get('absoluteURL') . '/modules/Student Dashboard/elective_windows_addProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('gibbonSchoolYearID', $gibbonSchoolYearID);

$row = $form->addRow();
    $row->addLabel('programme', __('Programme'));
    $row->addSelect('programme')->fromArray($programmeOptions)->required()->placeholder();

$row = $form->addRow();
    $row->addLabel('gibbonSchoolYearTermID', __('Term'));
    $row->addSelect('gibbonSchoolYearTermID')->fromArray($terms)->required()->placeholder();

$row = $form->addRow();
    $row->addLabel('maxElectives', __('Max Electives'))->description(__('Maximum number of electives a student can select.'));
    $row->addNumber('maxElectives')->required()->minimum(1)->maximum(20)->setValue(2);

$row = $form->addRow();
    $row->addLabel('ectsTarget', __('ECTS Target'))->description(__('Desired total ECTS credits from electives. Leave blank for no limit.'));
    $row->addNumber('ectsTarget')->minimum(0)->maximum(999)->decimalPlaces(1);

$row = $form->addRow();
    $row->addLabel('dateOpen', __('Opens'));
    $row->addDate('dateOpen')->required();

$row = $form->addRow();
    $row->addLabel('dateClose', __('Closes'));
    $row->addDate('dateClose')->required();

$row = $form->addRow();
    $row->addLabel('requiresApproval', __('Requires Approval'));
    $row->addYesNo('requiresApproval')->required()->selected('Y');

$row = $form->addRow();
    $row->addLabel('active', __('Active'));
    $row->addYesNo('active')->required()->selected('Y');

$row = $form->addRow();
    $row->addSubmit();

echo $form->getOutput();
