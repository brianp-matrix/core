<?php
/*
Student Dashboard — elective_windows.php
Admin: list and manage elective selection windows per programme/term.
*/

use Gibbon\Tables\DataTable;
use Gibbon\Services\Format;
use Gibbon\Module\StudentDashboard\Domain\CourseSelectionGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Student Dashboard/elective_windows.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Manage Elective Configuration'));

// Sub-navigation tabs
echo '<ul class="flex border-b mb-4" style="list-style:none;padding:0;margin:0 0 16px 0">';
echo '<li style="margin-right:4px"><a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Student Dashboard/elective_windows.php" class="inline-block px-4 py-2 text-sm font-medium border border-b-0 rounded-t bg-white" style="margin-bottom:-1px;border-bottom:2px solid white">' . __('Selection Windows') . '</a></li>';
echo '<li style="margin-right:4px"><a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Student Dashboard/elective_courses.php" class="inline-block px-4 py-2 text-sm text-gray-500 hover:text-gray-700">' . __('Core/Elective Courses') . '</a></li>';
echo '</ul>';

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$gateway = $container->get(CourseSelectionGateway::class);

$criteria = $gateway->newQueryCriteria(true)
    ->sortBy(['t.name', 'w.programme'])
    ->fromPOST();

$windows = $gateway->queryWindows($criteria, $gibbonSchoolYearID);

$table = DataTable::createPaginated('electiveWindows', $criteria);
$table->setTitle(__('Selection Windows'));

$table->addHeaderAction('add', __('Add'))
    ->setURL('/modules/Student Dashboard/elective_windows_add.php')
    ->displayLabel();

$table->addColumn('termName', __('Term'));
$table->addColumn('programme', __('Programme'));
$table->addColumn('maxElectives', __('Max Electives'));
$table->addColumn('ectsTarget', __('ECTS Target'))->format(function ($row) { return $row['ectsTarget'] !== null ? (float) $row['ectsTarget'] : '—'; });
$table->addColumn('dateOpen', __('Opens'))->format(function ($row) { return Format::date($row['dateOpen']); });
$table->addColumn('dateClose', __('Closes'))->format(function ($row) { return Format::date($row['dateClose']); });
$table->addColumn('requiresApproval', __('Approval'))->format(Format::using('yesNo', 'requiresApproval'));
$table->addColumn('active', __('Active'))->format(Format::using('yesNo', 'active'));

$table->addActionColumn()
    ->addParam('studentDashboardCourseSelectionWindowID')
    ->format(function ($row, $actions) {
        $actions->addAction('edit', __('Edit'))
            ->setURL('/modules/Student Dashboard/elective_windows_edit.php');
        $actions->addAction('delete', __('Delete'))
            ->setURL('/modules/Student Dashboard/elective_windows_delete.php');
    });

echo $table->render($windows);
