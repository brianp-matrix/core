<?php
/*
Admissions Pipeline — board_criteria_add.php
Add a new scoring criteria to the board review rubric.
*/

use Gibbon\Forms\Form;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\ProgrammeHelper;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/board_criteria.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs
    ->add(__('Board Review'), 'board_review.php')
    ->add(__('Scoring Criteria'), 'board_criteria.php')
    ->add(__('Add Criteria'));

$form = Form::create('addScoringCriteria', $session->get('absoluteURL') . '/modules/Admissions Pipeline/board_criteria_addProcess.php');
$form->addHiddenValue('address', $session->get('address'));

$form->addRow()->addHeading(__('Scoring Criteria'));

$row = $form->addRow();
    $row->addLabel('name', __('Criteria Name'))
        ->description(__('e.g. Academic Achievement, Interview Performance, Leadership Potential'));
    $row->addTextField('name')->required()->maxLength(120);

$row = $form->addRow();
    $row->addLabel('description', __('Description'))
        ->description(__('Guidance for reviewers on how to apply this criteria.'));
    $row->addTextArea('description')->setRows(3);

$row = $form->addRow();
    $row->addLabel('maxScore', __('Maximum Score'))
        ->description(__('Reviewers will score this criteria from 0 to this value.'));
    $row->addNumber('maxScore')->required()->setValue(10)->minimum(1)->maximum(100)->onlyInteger(true);

$row = $form->addRow();
    $row->addLabel('weight', __('Weight'))
        ->description(__('Multiplier for weighted average calculation. Default 1.00.'));
    $row->addNumber('weight')->required()->setValue('1.00')->minimum(0.01)->maximum(9.99)->decimalPlaces(2);

$settingGateway   = $container->get(SettingGateway::class);
$programmeOptions = ProgrammeHelper::getOptions(
    $pdo,
    $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '',
    $session->get('gibbonSchoolYearID')
);
$row = $form->addRow();
    $row->addLabel('programme', __('Programme'))
        ->description(__('Restrict this criteria to a specific programme, or leave blank for all.'));
    $row->addSelect('programme')
        ->fromArray(['' => __('-- All Programmes --')] + $programmeOptions);

$row = $form->addRow();
    $row->addLabel('sortOrder', __('Sort Order'))
        ->description(__('Lower numbers appear first on scoring forms.'));
    $row->addNumber('sortOrder')->setValue(0)->minimum(0)->maximum(999)->onlyInteger(true);

$row = $form->addRow();
    $row->addLabel('active', __('Active'));
    $row->addYesNo('active')->selected('Y');

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit();

echo $form->getOutput();
