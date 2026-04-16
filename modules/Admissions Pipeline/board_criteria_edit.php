<?php
/*
Admissions Pipeline — board_criteria_edit.php
Edit an existing scoring criteria.
*/

use Gibbon\Forms\Form;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ScoringGateway;
use Gibbon\Module\AdmissionsPipeline\ProgrammeHelper;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/board_criteria.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$criteriaID     = $_GET['admissionsPipelineScoringCriteriaID'] ?? '';
$scoringGateway = $container->get(ScoringGateway::class);
$record         = $scoringGateway->getByID($criteriaID);

if (empty($record)) {
    $page->addError(__('Scoring criteria not found.'));
    return;
}

$page->breadcrumbs
    ->add(__('Board Review'), 'board_review.php')
    ->add(__('Scoring Criteria'), 'board_criteria.php')
    ->add(__('Edit Criteria'));

$form = Form::create('editScoringCriteria', $session->get('absoluteURL') . '/modules/Admissions Pipeline/board_criteria_editProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('admissionsPipelineScoringCriteriaID', $criteriaID);

$form->addRow()->addHeading(__('Scoring Criteria'));

$row = $form->addRow();
    $row->addLabel('name', __('Criteria Name'));
    $row->addTextField('name')->required()->maxLength(120)->setValue($record['name']);

$row = $form->addRow();
    $row->addLabel('description', __('Description'))
        ->description(__('Guidance for reviewers on how to apply this criteria.'));
    $row->addTextArea('description')->setRows(3)->setValue($record['description'] ?? '');

$row = $form->addRow();
    $row->addLabel('maxScore', __('Maximum Score'))
        ->description(__('Reviewers will score this criteria from 0 to this value.'));
    $row->addNumber('maxScore')->required()->setValue($record['maxScore'])->minimum(1)->maximum(100)->onlyInteger(true);

$row = $form->addRow();
    $row->addLabel('weight', __('Weight'))
        ->description(__('Multiplier for weighted average calculation.'));
    $row->addNumber('weight')->required()->setValue(number_format($record['weight'], 2))->minimum(0.01)->maximum(9.99)->decimalPlaces(2);

$settingGateway   = $container->get(SettingGateway::class);
$programmeOptions = ProgrammeHelper::getOptions(
    $pdo,
    $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '',
    $session->get('gibbonSchoolYearID')
);
$row = $form->addRow();
    $row->addLabel('programme', __('Programme'))
        ->description(__('Restrict to a specific programme, or blank for all.'));
    $row->addSelect('programme')
        ->fromArray(['' => __('-- All Programmes --')] + $programmeOptions)
        ->selected($record['programme'] ?? '');

$row = $form->addRow();
    $row->addLabel('sortOrder', __('Sort Order'));
    $row->addNumber('sortOrder')->setValue($record['sortOrder'])->minimum(0)->maximum(999)->onlyInteger(true);

$row = $form->addRow();
    $row->addLabel('active', __('Active'));
    $row->addYesNo('active')->selected($record['active']);

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit();

echo $form->getOutput();
