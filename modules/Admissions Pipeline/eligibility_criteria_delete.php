<?php
/*
Admissions Pipeline — eligibility_criteria_delete.php
*/

use Gibbon\Forms\Prefab\DeleteForm;
use Gibbon\Module\AdmissionsPipeline\Domain\EligibilityCriteriaGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/eligibility_criteria.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$id = $_GET['admissionsPipelineEligibilityCriteriaID'] ?? '';
$gateway = $container->get(EligibilityCriteriaGateway::class);
$criterion = $gateway->getByID($id);

if (empty($criterion)) {
    $page->addError(__('Criterion not found.'));
    return;
}

$form = DeleteForm::createForm(
    $session->get('absoluteURL') . '/modules/Admissions Pipeline/eligibility_criteria_deleteProcess.php'
);
$form->addHiddenValue('admissionsPipelineEligibilityCriteriaID', $id);

echo $form->getOutput();
