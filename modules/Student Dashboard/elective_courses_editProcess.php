<?php
require_once '../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Student Dashboard/elective_courses.php';

if (!isActionAccessible($guid, $connection2, '/modules/Student Dashboard/elective_windows.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

$courseTypes = $_POST['courseType'] ?? [];
$termIDs    = $_POST['termID'] ?? [];
$autoEnrols = $_POST['autoEnrol'] ?? [];
$ectsValues = $_POST['ects'] ?? [];

foreach ($courseTypes as $id => $type) {
    $termID    = !empty($termIDs[$id]) ? $termIDs[$id] : null;
    $autoEnrol = $autoEnrols[$id] ?? 'Y';
    $ects      = isset($ectsValues[$id]) && $ectsValues[$id] !== '' ? (float) $ectsValues[$id] : null;

    $pdo->update(
        "UPDATE admissionsPipelineProgrammeCourse
         SET courseType = :courseType, ects = :ects, gibbonSchoolYearTermID = :termID, autoEnrol = :autoEnrol
         WHERE admissionsPipelineProgrammeCourseID = :id",
        ['courseType' => $type, 'ects' => $ects, 'termID' => $termID, 'autoEnrol' => $autoEnrol, 'id' => $id]
    );
}

header("Location: {$URL}&return=success0");
exit;
