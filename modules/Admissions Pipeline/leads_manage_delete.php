<?php
/*
Admissions Pipeline — leads_manage_delete.php
Confirm + process deletion of a lead record.
*/

use Gibbon\Forms\Prefab\DeleteForm;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;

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

// Block deletion if already converted to application
if (!empty($lead['gibbonAdmissionsApplicationID'])) {
    $page->addError(__('This lead has been converted to a formal application and cannot be deleted. Please manage the application through the Admissions module.'));
    return;
}

$form = DeleteForm::createForm(
    $session->get('absoluteURL') . '/modules/Admissions Pipeline/leads_manage_deleteProcess.php'
);
$form->addHiddenValue('admissionsPipelineLeadID', $admissionsPipelineLeadID);

echo $form->getOutput();
