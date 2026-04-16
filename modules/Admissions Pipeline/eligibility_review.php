<?php
/*
Admissions Pipeline — eligibility_review.php
Staff queue for reviewing eligibility submissions.
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Tables\DataTable;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Module\AdmissionsPipeline\Domain\EligibilitySubmissionGateway;

if (!isModuleAccessible($guid, $connection2)) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Review Eligibility Submissions'));

$submissionGateway = $container->get(EligibilitySubmissionGateway::class);

$criteria = $submissionGateway->newQueryCriteria(true)
    ->sortBy('timestampCreated', 'DESC')
    ->filterBy('result', $_GET['result'] ?? '')
    ->fromPOST();

$submissions = $submissionGateway->querySubmissionsForReview($criteria);

// Filter form
$filterForm = Form::create('filterEligibility', $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/eligibility_review.php');
$filterForm->setClass('noIntBorder fullWidth');

$row = $filterForm->addRow();
    $row->addLabel('result', __('Status'));
    $row->addSelect('result')->fromArray([
        ''                => __('All'),
        'Review Required' => __('Awaiting Review'),
        'Eligible'        => __('Approved'),
        'Ineligible'      => __('Rejected'),
        'Pending'         => __('Pending'),
    ])->selected($_GET['result'] ?? '');

$row = $filterForm->addRow();
    $row->addSearchSubmit($session, __('Clear Filters'), ['result']);

echo $filterForm->getOutput();

// Data table
$table = DataTable::createPaginated('eligibilityReview', $criteria);
$table->setTitle(__('Eligibility Submissions'));

$resultColours = [
    'Review Required' => '#D97706',
    'Eligible'        => '#059669',
    'Ineligible'      => '#DC2626',
    'Pending'         => '#6B7280',
];

$table->addColumn('name', __('Applicant'))
    ->format(function ($row) use ($session) {
        $url = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_manage_view.php&admissionsPipelineLeadID=' . $row['admissionsPipelineLeadID'];
        return '<a href="' . $url . '" class="underline">' . Format::name('', $row['preferredName'], $row['surname'], 'Student') . '</a>'
             . '<div class="text-xs text-gray-500">' . htmlspecialchars($row['email']) . '</div>';
    });

$table->addColumn('programmeInterest', __('Programme'));

$table->addColumn('result', __('Result'))
    ->format(function ($row) use ($resultColours) {
        $colour = $resultColours[$row['result']] ?? '#6B7280';
        $label = $row['result'];
        if ($row['flaggedForReview'] === 'Y') {
            $label .= ' (spot-check)';
        }
        return '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500;background:' . $colour . '20;color:' . $colour . ';border:1px solid ' . $colour . '40">'
             . htmlspecialchars($label) . '</span>';
    });

$table->addColumn('reviewMode', __('Mode'));

$table->addColumn('timestampCreated', __('Submitted'))
    ->format(function ($row) {
        return Format::dateReadable($row['timestampCreated']);
    });

$table->addActionColumn()
    ->addParam('admissionsPipelineEligibilitySubmissionID')
    ->addParam('admissionsPipelineLeadID')
    ->format(function ($row, $actions) {
        if (in_array($row['result'], ['Review Required', 'Ineligible', 'Pending'])) {
            $actions->addAction('accept', __('Approve'))
                ->setURL('/modules/Admissions Pipeline/eligibility_reviewProcess.php')
                ->addParam('decision', 'Eligible')
                ->setIcon('iconTick')
                ->directLink();
        }
        if (in_array($row['result'], ['Review Required', 'Eligible', 'Pending'])) {
            $actions->addAction('reject', __('Reject'))
                ->setURL('/modules/Admissions Pipeline/eligibility_reviewProcess.php')
                ->addParam('decision', 'Ineligible')
                ->setIcon('iconCross')
                ->directLink();
        }
        $actions->addAction('view', __('View Lead'))
            ->setURL('/modules/Admissions Pipeline/leads_manage_view.php');
    });

echo $table->render($submissions);
