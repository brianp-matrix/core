<?php
/*
Admissions Pipeline — leads_report_export.php
Exports all leads for the current school year as CSV.
*/

use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Domain\QueryCriteria;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_report.php')) {
    die('Access denied.');
}

$leadGateway        = $container->get(LeadGateway::class);
$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');

$criteria = $leadGateway->newQueryCriteria()
    ->sortBy('timestampCreated', 'DESC')
    ->pageSize(0); // all records

$leads = $leadGateway->queryLeads($criteria, $gibbonSchoolYearID);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="admissions-pipeline-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');

fputcsv($out, [
    'ID', 'Surname', 'Preferred name', 'Email', 'Phone',
    'Programme', 'Intake year', 'Status', 'Source',
    'Owner', 'Enquiry date', 'Last modified', 'Converted (application ID)',
]);

foreach ($leads as $row) {
    fputcsv($out, [
        $row['admissionsPipelineLeadID'],
        $row['surname'],
        $row['preferredName'],
        $row['email'],
        $row['phone'],
        $row['programmeInterest'],
        $row['intakeYear'],
        $row['status'],
        $row['source'],
        $row['ownerName'] ?? '',
        $row['timestampCreated'],
        $row['timestampModified'] ?? '',
        $row['gibbonAdmissionsApplicationID'] ?? '',
    ]);
}

fclose($out);
exit;
