<?php
/*
Admissions Pipeline — enrol_courses_add.php
Stage 7: Add a programme→course class mapping.
*/

use Gibbon\Forms\Form;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\ProgrammeHelper;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/enrol_courses.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs
    ->add(__('Student Enrolment'), 'enrol.php')
    ->add(__('Programme Course Mappings'), 'enrol_courses.php')
    ->add(__('Add Mapping'));

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');

// Build programme options
$settingGateway   = $container->get(SettingGateway::class);
$programmeOptions = ProgrammeHelper::getOptions(
    $pdo,
    $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '',
    $gibbonSchoolYearID
);

if (empty($programmeOptions)) {
    $page->addWarning(__('No programmes are defined yet. Please configure programmes in Pipeline Settings before adding course mappings.'));
}

// Build course class options — all classes across all courses
$courseClasses = $pdo->select(
    "SELECT cc.gibbonCourseClassID,
            CONCAT(c.name, '.', cc.name, ' (', sy.name, ')') AS label
     FROM gibbonCourseClass AS cc
     JOIN gibbonCourse AS c ON c.gibbonCourseID = cc.gibbonCourseID
     JOIN gibbonSchoolYear AS sy ON sy.gibbonSchoolYearID = c.gibbonSchoolYearID
     ORDER BY sy.sequenceNumber DESC, c.name ASC, cc.name ASC"
)->fetchAll(\PDO::FETCH_KEY_PAIR);

$form = Form::create('addCourseMapping', $session->get('absoluteURL') . '/modules/Admissions Pipeline/enrol_courses_addProcess.php');
$form->addHiddenValue('address', $session->get('address'));

$form->addRow()->addHeading(__('Add Programme → Course Mapping'));

$row = $form->addRow();
    $row->addLabel('programme', __('Programme'))
        ->description(__('The admissions pipeline programme this mapping applies to.'));
    $row->addSelect('programme')
        ->fromArray(['' => __('-- Select Programme --')] + $programmeOptions)
        ->required();

$row = $form->addRow();
    $row->addLabel('gibbonCourseClassID', __('Course Class'))
        ->description(__('The Gibbon course class to map. Students will be enrolled in this class when the programme is assigned.'));

if (empty($courseClasses)) {
    $row->addContent('<p class="text-gray-500 text-sm">' . __('No course classes found. Please create courses and classes in Timetable Admin first.') . '</p>');
} else {
    $row->addSelect('gibbonCourseClassID')
        ->fromArray(['' => __('-- Select Course Class --')] + $courseClasses)
        ->required();
}

$row = $form->addRow();
    $row->addLabel('autoEnrol', __('Auto-enrol'))
        ->description(__('If Yes, students will be automatically enrolled in this class during the enrolment process.'));
    $row->addYesNo('autoEnrol')->selected('Y');

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit();

echo $form->getOutput();
