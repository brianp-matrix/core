<?php
/*
Admissions Pipeline — enrol_courses.php
Stage 7: Programme-to-course mapping admin page.
Shows all mappings with Programme, Course, Class, Auto-enrol columns. Add/delete actions.
*/

use Gibbon\Forms\Form;
use Gibbon\Tables\DataTable;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\EnrolmentGateway;
use Gibbon\Module\AdmissionsPipeline\ProgrammeHelper;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/enrol_courses.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs
    ->add(__('Student Enrolment'), 'enrol.php')
    ->add(__('Programme Course Mappings'));

$page->return->addReturns([
    'success0' => __('Course mapping saved successfully.'),
    'success1' => __('Course mapping deleted successfully.'),
    'error2'   => __('Failed to save course mapping — please try again.'),
    'error3'   => __('Course mapping not found.'),
    'error4'   => __('This mapping already exists.'),
]);

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$enrolmentGateway   = $container->get(EnrolmentGateway::class);
$settingGateway     = $container->get(SettingGateway::class);

// --- Filter form ---
$filterProgramme = $_GET['programme'] ?? '';

$filterForm = Form::create('filterCourses', $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/enrol_courses.php');
$filterForm->setClass('noIntBorder fullWidth');
$filterForm->addHiddenValue('address', $session->get('address'));

$programmeOptions = ['' => __('All Programmes')] + ProgrammeHelper::getOptions(
    $pdo,
    $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '',
    $gibbonSchoolYearID
);

$row = $filterForm->addRow();
    $row->addLabel('programme', __('Programme'));
    $row->addSelect('programme')->fromArray($programmeOptions)->selected($filterProgramme);

$row = $filterForm->addRow();
    $row->addSearchSubmit($session, __('Clear Filters'), ['programme']);

echo $filterForm->getOutput();

// --- Data table ---
$criteria = $enrolmentGateway->newQueryCriteria(true)
    ->filterBy('programme', $filterProgramme)
    ->sortBy(['pc.programme', 'c.name', 'cc.name'])
    ->fromPOST();

$records = $enrolmentGateway->queryProgrammeCourseMappings($criteria);

$table = DataTable::createPaginated('enrolCourses', $criteria);
$table->setTitle(__('Programme → Course Class Mappings'));
$table->addMetaData('blankSlate', __('No course mappings defined yet. Add a mapping to enable automatic course enrolment when students are enrolled.'));

$table->addHeaderAction('add', __('Add Mapping'))
    ->setURL('/modules/Admissions Pipeline/enrol_courses_add.php')
    ->displayLabel();

$table->addColumn('programme', __('Programme'))
    ->sortable(['pc.programme']);

$table->addColumn('courseDisplay', __('Course.Class'))
    ->sortable(['c.name', 'cc.name'])
    ->format(function ($row) {
        return htmlspecialchars($row['courseName']) . '.<strong>' . htmlspecialchars($row['className']) . '</strong>';
    });

$table->addColumn('autoEnrol', __('Auto-enrol'))
    ->format(function ($row) {
        $isAuto = $row['autoEnrol'] === 'Y';
        $colour = $isAuto ? '#059669' : '#9CA3AF';
        $label  = $isAuto ? __('Yes') : __('No');
        return '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500;background:' . $colour . '20;color:' . $colour . ';border:1px solid ' . $colour . '40">' . $label . '</span>';
    });

$table->addActionColumn()
    ->addParam('admissionsPipelineProgrammeCourseID')
    ->format(function ($row, $actions) {
        $actions->addAction('delete', __('Delete'))
            ->setURL('/modules/Admissions Pipeline/enrol_courses_delete.php');
    });

echo $table->render($records);
