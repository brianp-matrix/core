<?php
/*
Admissions Pipeline — enrol_courses_addProcess.php
Stage 7: Inserts a new programme→course class mapping.
*/

use Gibbon\Module\AdmissionsPipeline\Domain\EnrolmentGateway;

require __DIR__ . '/../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/enrol_courses.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/enrol_courses.php')) {
    header("Location: {$URL}&return=error0");
    exit;
}

$programme          = trim($_POST['programme']          ?? '');
$gibbonCourseClassID = trim($_POST['gibbonCourseClassID'] ?? '');
$autoEnrol          = in_array($_POST['autoEnrol'] ?? '', ['Y', 'N']) ? $_POST['autoEnrol'] : 'Y';

if (empty($programme) || empty($gibbonCourseClassID)) {
    header("Location: {$URL}&return=error1");
    exit;
}

// Validate the course class exists
$classExists = $pdo->selectOne(
    "SELECT gibbonCourseClassID FROM gibbonCourseClass WHERE gibbonCourseClassID = :id",
    ['id' => $gibbonCourseClassID]
);

if (empty($classExists)) {
    header("Location: {$URL}&return=error1");
    exit;
}

// Check for duplicate mapping
$existing = $pdo->selectOne(
    "SELECT admissionsPipelineProgrammeCourseID
     FROM admissionsPipelineProgrammeCourse
     WHERE programme = :programme AND gibbonCourseClassID = :classID",
    ['programme' => $programme, 'classID' => $gibbonCourseClassID]
);

if (!empty($existing)) {
    header("Location: {$URL}&return=error4");
    exit;
}

$enrolmentGateway = $container->get(EnrolmentGateway::class);
$result = $enrolmentGateway->insertProgrammeCourseMapping([
    'programme'           => $programme,
    'gibbonCourseClassID' => $gibbonCourseClassID,
    'autoEnrol'           => $autoEnrol,
]);

header("Location: {$URL}&return=" . ($result ? 'success0' : 'error2'));
exit;
