<?php
/*
Admissions Pipeline — docs_report_missing.php
Shows all leads with at least one outstanding required document.
*/

use Gibbon\Services\Format;
use Gibbon\Tables\DataTable;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_report_missing.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$page->breadcrumbs->add(__('Missing Documents Report'));

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$documentGateway    = $container->get(DocumentGateway::class);

$criteria = $documentGateway->newQueryCriteria(true)
    ->sortBy('outstandingDocs', 'DESC')
    ->fromPOST();

$results = $documentGateway->queryLeadsWithMissingDocs($criteria, $gibbonSchoolYearID);

$table = DataTable::createPaginated('missingDocs', $criteria);
$table->setTitle(__('Leads with outstanding documents'));

$leadStatusColors = [
    'New'             => '#6B7280',
    'Contacted'       => '#2563EB',
    'Interested'      => '#7C3AED',
    'Visit/Interview' => '#D97706',
    'Applied'         => '#059669',
];

$table->addColumn('name', __('Applicant'))
    ->format(function ($row) use ($session) {
        $url = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/docs_manage.php&admissionsPipelineLeadID=' . $row['admissionsPipelineLeadID'];
        return '<a href="' . $url . '" class="underline">'
             . Format::name('', $row['preferredName'], $row['surname'], 'Student') . '</a>'
             . '<div class="text-xs text-gray-500">' . htmlspecialchars($row['email']) . '</div>';
    });

$table->addColumn('leadStatus', __('Pipeline status'))
    ->format(function ($row) use ($leadStatusColors) {
        $colour = $leadStatusColors[$row['leadStatus']] ?? '#6B7280';
        return '<span style="font-size:11px;font-weight:500;padding:2px 7px;border-radius:4px;'
             . 'background:' . $colour . '20;color:' . $colour . ';border:1px solid ' . $colour . '40">'
             . htmlspecialchars($row['leadStatus']) . '</span>';
    });

$table->addColumn('programmeInterest', __('Programme'));

$table->addColumn('outstandingDocs', __('Outstanding'))
    ->format(function ($row) {
        return '<span class="text-red-600 font-semibold">' . $row['outstandingDocs'] . '</span>'
             . ' <span class="text-gray-400 text-xs">of ' . $row['totalDocs'] . ' required</span>';
    });

$table->addColumn('verifiedDocs', __('Verified'))
    ->format(function ($row) {
        return '<span class="text-green-700">' . $row['verifiedDocs'] . '</span>';
    });

$table->addActionColumn()
    ->addParam('admissionsPipelineLeadID')
    ->format(function ($row, $actions) {
        $actions->addAction('view', __('View documents'))
            ->setURL('/modules/Admissions Pipeline/docs_manage.php')
            ->setIcon('markbook');
    });

echo $table->render($results);

// Export link
echo '<p class="mt-4"><a href="' . $session->get('absoluteURL')
   . '/index.php?q=/modules/Admissions Pipeline/docs_report_missing_export.php" class="button">'
   . __('Export to CSV') . '</a></p>';
