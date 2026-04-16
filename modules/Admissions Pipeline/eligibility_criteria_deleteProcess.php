<?php
/*
Admissions Pipeline — eligibility_criteria_deleteProcess.php
Soft-delete: sets active = N.
*/

use Gibbon\Module\AdmissionsPipeline\Domain\EligibilityCriteriaGateway;

require __DIR__ . '/../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/eligibility_criteria.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/eligibility_criteria.php')) {
    header("Location: $URL&return=error0"); exit;
}

$id = intval($_POST['admissionsPipelineEligibilityCriteriaID'] ?? 0);
if (!$id) {
    header("Location: $URL&return=error1"); exit;
}

$gateway = $container->get(EligibilityCriteriaGateway::class);
$gateway->update($id, ['active' => 'N']);

header("Location: $URL&return=success0");
exit;
