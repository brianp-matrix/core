<?php
/*
Admissions Pipeline — grades_approve.php
Staff view: paginated list of imported grades pending approval.
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Tables\DataTable;
use Gibbon\Module\AdmissionsPipeline\Domain\GradeImportGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/grades_approve.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Grade Approval'));

$page->return->addReturns([
    'success0' => __('Grade updated successfully.'),
]);

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$gradeGateway = $container->get(GradeImportGateway::class);

$statusFilter = $_GET['status'] ?? 'Pending';

// Filter form
$filterForm = Form::create('filterGrades', $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/grades_approve.php');
$filterForm->setClass('noIntBorder fullWidth');
$filterForm->addHiddenValue('address', $session->get('address'));

$row = $filterForm->addRow();
    $row->addLabel('status', __('Status'));
    $row->addSelect('status')->fromArray([
        ''         => __('All'),
        'Pending'  => __('Pending'),
        'Approved' => __('Approved'),
        'Rejected' => __('Rejected'),
    ])->selected($statusFilter);

$row = $filterForm->addRow();
    $row->addSearchSubmit($session, __('Clear Filters'), ['status']);

echo $filterForm->getOutput();

// Data table
$criteria = $gradeGateway->newQueryCriteria(true)
    ->filterBy('status', $statusFilter)
    ->sortBy('g.timestampCreated', 'DESC')
    ->fromPOST();

$grades = $gradeGateway->queryGrades($criteria, $gibbonSchoolYearID);

$table = DataTable::createPaginated('gradeApproval', $criteria);
$table->setTitle(__('Imported Grades'));

$table->addColumn('studentName', __('Student'))
    ->format(function ($row) {
        return $row['studentName'] ?: '<span class="text-gray-400">' . __('Unlinked') . '</span>';
    });

$table->addColumn('subject', __('Subject'));
$table->addColumn('grade', __('Grade'));
$table->addColumn('source', __('Source'));

$table->addColumn('status', __('Status'))
    ->format(function ($row) {
        $colours = ['Pending' => '#D97706', 'Approved' => '#059669', 'Rejected' => '#DC2626'];
        $c = $colours[$row['status']] ?? '#6B7280';
        return '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500;background:' . $c . '20;color:' . $c . ';border:1px solid ' . $c . '40">'
             . htmlspecialchars($row['status']) . '</span>';
    });

$table->addColumn('timestampCreated', __('Imported'))
    ->format(fn($row) => Format::dateReadable($row['timestampCreated']));

$table->addActionColumn()
    ->addParam('admissionsPipelineGradeImportID')
    ->format(function ($row, $actions) {
        $actions->addAction('view', __('View'))
            ->setURL('/modules/Admissions Pipeline/grades_approve_view.php');
        if (empty($row['admissionsPipelineLeadID'])) {
            $actions->addAction('link', __('Link to Lead'))
                ->setURL('/modules/Admissions Pipeline/grades_approve_link.php')
                ->setIcon('attendance');
        }
    });

echo $table->render($grades);
