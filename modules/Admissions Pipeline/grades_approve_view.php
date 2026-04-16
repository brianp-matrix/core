<?php
/*
Admissions Pipeline — grades_approve_view.php
View details of a single grade record awaiting approval.
*/

use Gibbon\Services\Format;
use Gibbon\Module\AdmissionsPipeline\Domain\GradeImportGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/grades_approve.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$gradeID = $_GET['admissionsPipelineGradeImportID'] ?? '';

if (empty($gradeID)) {
    $page->addError(__('No grade record specified.'));
    return;
}

$gradeGateway = $container->get(GradeImportGateway::class);
$grade = $gradeGateway->getByID($gradeID);

if (empty($grade)) {
    $page->addError(__('Grade record not found.'));
    return;
}

$lead = $container->get(LeadGateway::class)->getLeadByID($grade['admissionsPipelineLeadID']);

$page->breadcrumbs
    ->add(__('Grade Approval'), 'grades_approve.php')
    ->add(__('View Grade'));

echo '<div class="p-4 bg-white rounded-lg border mb-4">';
echo '<h4 class="font-semibold mb-2">' . __('Grade Details') . '</h4>';
echo '<table class="text-sm w-full">';
echo '<tr><td class="text-gray-500 pr-4 py-1 w-40">' . __('Student') . '</td><td>' . ($lead ? Format::name('', $lead['preferredName'], $lead['surname'], 'Student') : '—') . '</td></tr>';
echo '<tr><td class="text-gray-500 pr-4 py-1">' . __('Subject') . '</td><td>' . htmlspecialchars($grade['subject'] ?? '') . '</td></tr>';
echo '<tr><td class="text-gray-500 pr-4 py-1">' . __('Grade') . '</td><td>' . htmlspecialchars($grade['grade'] ?? '') . '</td></tr>';
echo '<tr><td class="text-gray-500 pr-4 py-1">' . __('Source') . '</td><td>' . htmlspecialchars($grade['source'] ?? '') . '</td></tr>';
echo '<tr><td class="text-gray-500 pr-4 py-1">' . __('Status') . '</td><td>' . htmlspecialchars($grade['status'] ?? '') . '</td></tr>';
echo '<tr><td class="text-gray-500 pr-4 py-1">' . __('Imported') . '</td><td>' . Format::dateReadable($grade['timestampCreated'] ?? '') . '</td></tr>';
echo '</table>';
echo '</div>';

if (!empty($grade['notes'])) {
    echo '<div class="p-4 bg-gray-50 rounded-lg border mb-4">';
    echo '<h4 class="font-semibold text-sm mb-1">' . __('Notes') . '</h4>';
    echo '<p class="text-sm text-gray-600">' . nl2br(htmlspecialchars($grade['notes'])) . '</p>';
    echo '</div>';
}

echo '<p><a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/grades_approve.php" class="button">' . __('Back to Grade Approval') . '</a></p>';
