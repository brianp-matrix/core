<?php
/*
Admissions Pipeline — board_criteria_delete.php
Confirm deletion of a scoring criteria.
*/

use Gibbon\Forms\Prefab\DeleteForm;
use Gibbon\Module\AdmissionsPipeline\Domain\ScoringGateway;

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
    ->add(__('Delete Criteria'));

$form = DeleteForm::createForm(
    $session->get('absoluteURL') . '/modules/Admissions Pipeline/board_criteria_deleteProcess.php'
);
$form->addHiddenValue('admissionsPipelineScoringCriteriaID', $criteriaID);

echo $form->getOutput();
