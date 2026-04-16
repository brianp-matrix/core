<?php
/*
Admissions Pipeline — enrol_courses_deleteProcess.php
Stage 7: Deletes a programme→course class mapping.
*/

use Gibbon\Module\AdmissionsPipeline\Domain\EnrolmentGateway;

require __DIR__ . '/../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/enrol_courses.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/enrol_courses.php')) {
    header("Location: {$URL}&return=error0");
    exit;
}

$mappingID = intval($_POST['admissionsPipelineProgrammeCourseID'] ?? 0);

if ($mappingID < 1) {
    header("Location: {$URL}&return=error1");
    exit;
}

$enrolmentGateway = $container->get(EnrolmentGateway::class);
$record           = $enrolmentGateway->getByID($mappingID);

if (empty($record)) {
    header("Location: {$URL}&return=error3");
    exit;
}

$deleted = $enrolmentGateway->deleteProgrammeCourseMapping($mappingID);

header("Location: {$URL}&return=" . ($deleted ? 'success1' : 'error2'));
exit;
