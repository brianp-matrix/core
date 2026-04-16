<?php
/*
Admissions Pipeline — grades_approve_linkProcess.php
Links an imported grade to a pipeline lead.
*/

use Gibbon\Module\AdmissionsPipeline\Domain\GradeImportGateway;

require __DIR__ . '/../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/grades_approve.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/grades_approve.php')) {
    header("Location: $URL&return=error0");
    exit;
}

$gradeID = intval($_POST['admissionsPipelineGradeImportID'] ?? 0);
$leadID  = intval($_POST['admissionsPipelineLeadID'] ?? 0);

if (!$gradeID || !$leadID) {
    header("Location: $URL&return=error1");
    exit;
}

$gradeGateway = $container->get(GradeImportGateway::class);
$grade = $gradeGateway->getByID($gradeID);

if (empty($grade)) {
    header("Location: $URL&return=error1");
    exit;
}

$gradeGateway->update($gradeID, [
    'admissionsPipelineLeadID' => $leadID,
]);

header("Location: $URL&return=success0");
exit;
