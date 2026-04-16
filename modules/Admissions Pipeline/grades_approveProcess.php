<?php
/*
Admissions Pipeline — grades_approveProcess.php
Processes grade approval/rejection.
*/

use Gibbon\Module\AdmissionsPipeline\Domain\GradeImportGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;

require __DIR__ . '/../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/grades_approve.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/grades_approve.php')) {
    header("Location: $URL&return=error0");
    exit;
}

$gradeID  = intval($_POST['admissionsPipelineGradeImportID'] ?? 0);
$action   = $_POST['approvalAction'] ?? '';
$notes    = trim($_POST['notes'] ?? '');

if (!$gradeID || !in_array($action, ['Approved', 'Rejected'])) {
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
    'status'                 => $action,
    'notes'                  => $notes,
    'gibbonPersonIDApproved' => $session->get('gibbonPersonID'),
    'timestampApproved'      => date('Y-m-d H:i:s'),
]);

$container->get(ActivityGateway::class)->logActivity(
    $grade['admissionsPipelineLeadID'],
    $session->get('gibbonPersonID'),
    'Note',
    'Grade "' . ($grade['subject'] ?? '') . '" marked as ' . $action . ($notes ? ': ' . $notes : '') . '.'
);

header("Location: $URL&return=success0");
exit;
