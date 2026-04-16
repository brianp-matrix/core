<?php
/*
Admissions Pipeline — docs_report_export.php
CSV export of missing documents report.
*/

use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;
use Gibbon\Domain\QueryCriteria;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_report.php')) {
    die('Access denied.');
}

$docGateway = $container->get(DocumentGateway::class);
$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');

$criteria = $docGateway->newQueryCriteria()
    ->filterBy('programme', $_GET['programme'] ?? '')
    ->filterBy('required',  $_GET['required']  ?? '')
    ->filterBy('leadStatus',$_GET['leadStatus'] ?? '')
    ->sortBy(['l.surname','l.preferredName','tpl.name'])
    ->pageSize(0);

$missing = $docGateway->queryMissingDocuments($criteria, $gibbonSchoolYearID);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="missing-documents-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Lead ID', 'Surname', 'Preferred name', 'Email', 'Programme', 'Lead status', 'Document', 'Required', 'Document status']);

foreach ($missing as $row) {
    fputcsv($out, [
        $row['admissionsPipelineLeadID'],
        $row['surname'],
        $row['preferredName'],
        $row['email'],
        $row['programmeInterest'],
        $row['leadStatus'],
        $row['documentName'],
        $row['isRequired'] === 'Y' ? 'Yes' : 'No',
        $row['docStatus'],
    ]);
}

fclose($out);
exit;
