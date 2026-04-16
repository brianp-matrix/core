<?php
/*
Admissions Pipeline — enrol_courses_delete.php
Stage 7: Confirm deletion of a programme→course class mapping.
*/

use Gibbon\Forms\Prefab\DeleteForm;
use Gibbon\Module\AdmissionsPipeline\Domain\EnrolmentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/enrol_courses.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$mappingID        = $_GET['admissionsPipelineProgrammeCourseID'] ?? '';
$enrolmentGateway = $container->get(EnrolmentGateway::class);
$record           = $enrolmentGateway->getByID($mappingID);

if (empty($record)) {
    $page->addError(__('Course mapping not found.'));
    return;
}

// Fetch display name for the mapping
$courseInfo = $pdo->selectOne(
    "SELECT CONCAT(c.name, '.', cc.name) AS courseDisplay
     FROM gibbonCourseClass AS cc
     JOIN gibbonCourse AS c ON c.gibbonCourseID = cc.gibbonCourseID
     WHERE cc.gibbonCourseClassID = :id",
    ['id' => $record['gibbonCourseClassID']]
);

$page->breadcrumbs
    ->add(__('Student Enrolment'), 'enrol.php')
    ->add(__('Programme Course Mappings'), 'enrol_courses.php')
    ->add(__('Delete Mapping'));

$form = DeleteForm::createForm(
    $session->get('absoluteURL') . '/modules/Admissions Pipeline/enrol_courses_deleteProcess.php'
);
$form->addHiddenValue('admissionsPipelineProgrammeCourseID', $mappingID);

// Show what's being deleted
$form->addRow()->addContent(
    '<div class="p-4 bg-gray-50 rounded border mb-4 text-sm">'
    . '<strong>' . __('Programme:') . '</strong> ' . htmlspecialchars($record['programme'])
    . ' &rarr; '
    . '<strong>' . __('Course:') . '</strong> ' . htmlspecialchars($courseInfo['courseDisplay'] ?? $record['gibbonCourseClassID'])
    . '</div>'
);

echo $form->getOutput();
