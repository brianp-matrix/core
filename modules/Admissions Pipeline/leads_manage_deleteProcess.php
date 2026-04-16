<?php
/*
Admissions Pipeline — leads_manage_deleteProcess.php
*/

use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;

require __DIR__ . '/../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_manage.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_manage.php')) {
    header("Location: $URL&return=error0"); exit;
}

$leadID      = intval($_POST['admissionsPipelineLeadID'] ?? 0);
$leadGateway = $container->get(LeadGateway::class);
$lead        = $leadGateway->getByID($leadID);

if (empty($lead) || !empty($lead['gibbonAdmissionsApplicationID'])) {
    header("Location: $URL&return=error1"); exit;
}

// Delete activity log first (FK constraint)
$pdo->delete(
    "DELETE FROM admissionsPipelineActivity WHERE admissionsPipelineLeadID = :id",
    ['id' => $leadID]
);

// Unlink any web enquiry
$pdo->update(
    "UPDATE admissionsPipelineWebEnquiry SET admissionsPipelineLeadID = NULL, status = 'Pending' WHERE admissionsPipelineLeadID = :id",
    ['id' => $leadID]
);

$deleted = $leadGateway->delete($leadID);

if (!$deleted) {
    header("Location: $URL&return=error2"); exit;
}

header("Location: $URL&return=success0");
exit;
