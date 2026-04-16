<?php
/*
Student Dashboard — elective_approve.php
Admin: review and approve/reject student elective selections.
*/

use Gibbon\Tables\DataTable;
use Gibbon\Services\Format;
use Gibbon\Module\StudentDashboard\Domain\CourseSelectionGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Student Dashboard/elective_approve.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Approve Elective Selections'));

$page->return->addReturns([
    'success0' => __('Selections updated successfully.'),
    'success1' => __('Selections approved and students enrolled in courses.'),
]);

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$gateway = $container->get(CourseSelectionGateway::class);

$criteria = $gateway->newQueryCriteria(true)
    ->sortBy(['s.timestampSelected'], 'DESC')
    ->filterBy('status', 'Pending')
    ->fromPOST();

$selections = $gateway->queryPendingSelections($criteria, $gibbonSchoolYearID);

$table = DataTable::createPaginated('electiveApproval', $criteria);
$table->setTitle(__('Student Elective Selections'));

$table->addMetaData('filterOptions', [
    'status:Pending'  => __('Status') . ': ' . __('Pending'),
    'status:Approved' => __('Status') . ': ' . __('Approved'),
    'status:Rejected' => __('Status') . ': ' . __('Rejected'),
]);

$table->addColumn('studentName', __('Student'));
$table->addColumn('programme', __('Programme'));
$table->addColumn('termName', __('Term'));
$table->addColumn('courseName', __('Course'))
    ->format(function ($row) {
        return $row['courseShort'] . ' — ' . $row['courseName'];
    });
$table->addColumn('className', __('Class'));
$table->addColumn('ects', __('ECTS'))
    ->format(function ($row) {
        return $row['ects'] !== null ? (float) $row['ects'] : '—';
    });
$table->addColumn('studentEctsTotal', __('Student ECTS'))
    ->format(function ($row) {
        $total = (float) $row['studentEctsTotal'];
        $target = $row['ectsTarget'] !== null ? (float) $row['ectsTarget'] : null;
        if ($target !== null) {
            $color = $total >= $target ? 'text-green-600' : '';
            return '<span class="' . $color . '">' . $total . ' / ' . $target . '</span>';
        }
        return $total ?: '—';
    });
$table->addColumn('capacity', __('Capacity'))
    ->format(function ($row) {
        $current = (int) $row['currentEnrolment'];
        $max     = $row['enrolmentMax'] ? (int) $row['enrolmentMax'] : '—';
        $color   = ($row['enrolmentMax'] && $current >= $row['enrolmentMax']) ? 'text-red-600' : '';
        return '<span class="' . $color . '">' . $current . ' / ' . $max . '</span>';
    });

$statusColors = [
    'Pending'  => '#D97706',
    'Approved' => '#059669',
    'Rejected' => '#DC2626',
];

$table->addColumn('status', __('Status'))
    ->format(function ($row) use ($statusColors) {
        $c = $statusColors[$row['status']] ?? '#6B7280';
        return '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500;background:' . $c . '20;color:' . $c . ';border:1px solid ' . $c . '40">' . __($row['status']) . '</span>';
    });

$table->addColumn('timestampSelected', __('Selected'))
    ->format(function ($row) { return Format::dateTimeReadable($row['timestampSelected']); });

$table->addActionColumn()
    ->addParam('studentDashboardCourseSelectionID')
    ->format(function ($row, $actions) {
        if ($row['status'] === 'Pending') {
            $actions->addAction('accept', __('Approve'))
                ->setIcon('iconTick')
                ->directLink()
                ->setURL('/modules/Student Dashboard/elective_approve_process.php')
                ->addParam('action', 'approve');

            $actions->addAction('reject', __('Reject'))
                ->setIcon('iconCross')
                ->directLink()
                ->setURL('/modules/Student Dashboard/elective_approve_process.php')
                ->addParam('action', 'reject');
        }
    });

echo $table->render($selections);
