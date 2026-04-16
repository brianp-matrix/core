<?php
/*
Admissions Pipeline — board_review.php
Board review dashboard: all leads with aggregate scores and decision status.
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Tables\DataTable;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ScoringGateway;
use Gibbon\Module\AdmissionsPipeline\ProgrammeHelper;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/board_review.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Board Review'));

$page->return->addReturns([
    'success0' => __('Decision saved successfully.'),
    'success1' => __('Scores saved successfully.'),
]);

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$scoringGateway     = $container->get(ScoringGateway::class);
$settingGateway     = $container->get(SettingGateway::class);

// --- Filter form ---
$filters = [
    'programme' => $_GET['programme'] ?? '',
    'decision'  => $_GET['decision']  ?? '',
    'search'    => $_GET['search']    ?? '',
];

$filterForm = Form::create('filterBoard', $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/board_review.php');
$filterForm->setClass('noIntBorder fullWidth');
$filterForm->addHiddenValue('address', $session->get('address'));

$row = $filterForm->addRow();
    $row->addLabel('search', __('Search'));
    $row->addTextField('search')->setValue($filters['search'])->maxLength(50);

$programmeOptions = ['' => __('All Programmes')] + ProgrammeHelper::getOptions(
    $pdo,
    $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '',
    $gibbonSchoolYearID
);
$row = $filterForm->addRow();
    $row->addLabel('programme', __('Programme'));
    $row->addSelect('programme')->fromArray($programmeOptions)->selected($filters['programme']);

$decisionOptions = [
    ''                    => __('All Decisions'),
    'Pending Review'      => __('Pending Review'),
    'Shortlisted'         => __('Shortlisted'),
    'Interview'           => __('Interview'),
    'Conditional Offer'   => __('Conditional Offer'),
    'Unconditional Offer' => __('Unconditional Offer'),
    'Waitlisted'          => __('Waitlisted'),
    'Rejected'            => __('Rejected'),
    'Enrolled'            => __('Enrolled'),
];
$row = $filterForm->addRow();
    $row->addLabel('decision', __('Decision'));
    $row->addSelect('decision')->fromArray($decisionOptions)->selected($filters['decision']);

$row = $filterForm->addRow();
    $row->addSearchSubmit($session, __('Clear Filters'), ['programme', 'decision', 'search']);

echo $filterForm->getOutput();

// --- Data table ---
$criteria = $scoringGateway->newQueryCriteria(true)
    ->searchBy(['l.surname', 'l.preferredName'], $filters['search'])
    ->filterBy('programme', $filters['programme'])
    ->filterBy('decision',  $filters['decision'])
    ->sortBy('l.surname', 'ASC')
    ->fromPOST();

$leads = $scoringGateway->getLeadsWithScoreSummary($criteria, $gibbonSchoolYearID);

$table = DataTable::createPaginated('boardReview', $criteria);
$table->setTitle(__('Board Review'));
$table->addMetaData('blankSlate', __('No leads found for this school year.'));

// Header actions
if (isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/board_criteria.php')) {
    $table->addHeaderAction('criteria', __('Scoring Criteria'))
        ->setURL('/modules/Admissions Pipeline/board_criteria.php')
        ->setIcon('config')
        ->displayLabel();
}

$decisionColours = [
    'Pending Review'      => '#6B7280',
    'Shortlisted'         => '#2563EB',
    'Interview'           => '#7C3AED',
    'Conditional Offer'   => '#D97706',
    'Unconditional Offer' => '#059669',
    'Waitlisted'          => '#9CA3AF',
    'Rejected'            => '#DC2626',
    'Enrolled'            => '#065F46',
];

$table->addColumn('name', __('Name'))
    ->sortable(['l.surname', 'l.preferredName'])
    ->format(function ($row) use ($session) {
        $url = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/board_review_view.php&admissionsPipelineLeadID=' . $row['admissionsPipelineLeadID'];
        return '<a href="' . $url . '" class="underline">'
             . Format::name('', $row['preferredName'], $row['surname'], 'Student')
             . '</a>';
    });

$table->addColumn('programmeInterest', __('Programme'))
    ->sortable(['l.programmeInterest']);

$table->addColumn('intakeYear', __('Intake'))
    ->sortable(['l.intakeYear']);

$table->addColumn('weightedScore', __('Score'))
    ->sortable(['bd.weightedScore'])
    ->format(function ($row) {
        if ($row['weightedScore'] === null) {
            return '<span class="text-gray-400">—</span>';
        }
        $score = (float) $row['weightedScore'];
        // Colour the score bar from red → amber → green
        if ($score >= 70) {
            $colour = '#059669';
        } elseif ($score >= 40) {
            $colour = '#D97706';
        } else {
            $colour = '#DC2626';
        }
        return '<span style="font-weight:600;color:' . $colour . '">' . number_format($score, 1) . '%</span>';
    });

$table->addColumn('reviewerCount', __('Reviewers'))
    ->sortable(['bd.reviewerCount'])
    ->format(function ($row) {
        $count = (int) ($row['reviewerCount'] ?? 0);
        return $count > 0 ? $count : '<span class="text-gray-400">0</span>';
    });

$table->addColumn('decisionDisplay', __('Decision'))
    ->sortable(['bd.decision'])
    ->format(function ($row) use ($decisionColours) {
        $dec = $row['decisionDisplay'] ?? 'Pending Review';
        $c   = $decisionColours[$dec] ?? '#6B7280';
        return '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500;background:' . $c . '20;color:' . $c . ';border:1px solid ' . $c . '40">'
             . htmlspecialchars($dec) . '</span>';
    });

$table->addActionColumn()
    ->addParam('admissionsPipelineLeadID')
    ->format(function ($row, $actions) {
        $actions->addAction('score', __('Score'))
            ->setURL('/modules/Admissions Pipeline/board_score.php')
            ->setIcon('markbook');
        $actions->addAction('view', __('View All Scores'))
            ->setURL('/modules/Admissions Pipeline/board_review_view.php');
        $actions->addAction('decide', __('Record Decision'))
            ->setURL('/modules/Admissions Pipeline/board_decide.php')
            ->setIcon('attendance');
    });

echo $table->render($leads);
