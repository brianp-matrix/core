<?php
/*
Admissions Pipeline — ratification_record.php
View the full academic record for a lead, including all grades and ratification status.
*/

use Gibbon\Services\Format;
use Gibbon\Module\AdmissionsPipeline\Domain\RatificationGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\GradeImportGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/ratification.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$leadID = $_GET['admissionsPipelineLeadID'] ?? '';

if (empty($leadID)) {
    $page->addError(__('No lead specified.'));
    return;
}

$lead = $container->get(LeadGateway::class)->getLeadByID($leadID);
if (empty($lead)) {
    $page->addError(__('Lead not found.'));
    return;
}

$page->breadcrumbs
    ->add(__('Academic Record Ratification'), 'ratification.php')
    ->add(Format::name('', $lead['preferredName'], $lead['surname'], 'Student'));

echo '<div class="p-4 bg-white rounded-lg border mb-4">';
echo '<h4 class="font-semibold mb-2">' . Format::name('', $lead['preferredName'], $lead['surname'], 'Student') . '</h4>';
echo '<p class="text-sm text-gray-500">' . htmlspecialchars($lead['email']) . ' &bull; ' . htmlspecialchars($lead['programmeInterest']) . '</p>';
echo '</div>';

// Grades for this lead
$gradeGateway = $container->get(GradeImportGateway::class);
$grades = $gradeGateway->getGradesForLead($leadID);

echo '<h4 class="font-semibold text-sm mt-4 mb-2">' . __('Imported Grades') . '</h4>';
if (empty($grades)) {
    echo '<p class="text-sm text-gray-500">' . __('No grades have been imported for this lead.') . '</p>';
} else {
    echo '<table class="w-full text-sm border-collapse mb-4">';
    echo '<thead><tr class="bg-gray-100 text-gray-600 text-xs uppercase">';
    echo '<th class="text-left p-2">' . __('Subject') . '</th>';
    echo '<th class="text-left p-2">' . __('Grade') . '</th>';
    echo '<th class="text-left p-2">' . __('Source') . '</th>';
    echo '<th class="text-left p-2">' . __('Status') . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($grades as $g) {
        echo '<tr class="border-b border-gray-100">';
        echo '<td class="p-2">' . htmlspecialchars($g['subject'] ?? '') . '</td>';
        echo '<td class="p-2">' . htmlspecialchars($g['grade'] ?? '') . '</td>';
        echo '<td class="p-2">' . htmlspecialchars($g['source'] ?? '') . '</td>';
        echo '<td class="p-2">' . htmlspecialchars($g['status'] ?? '') . '</td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
}

// Ratification records for this lead
$ratGateway = $container->get(RatificationGateway::class);
$records = $ratGateway->getRatificationsForLead($leadID);

echo '<h4 class="font-semibold text-sm mt-4 mb-2">' . __('Ratification History') . '</h4>';
if (empty($records)) {
    echo '<p class="text-sm text-gray-500">' . __('No ratification records found for this lead.') . '</p>';
} else {
    echo '<table class="w-full text-sm border-collapse">';
    echo '<thead><tr class="bg-gray-100 text-gray-600 text-xs uppercase">';
    echo '<th class="text-left p-2">' . __('Status') . '</th>';
    echo '<th class="text-left p-2">' . __('Decision') . '</th>';
    echo '<th class="text-left p-2">' . __('Notes') . '</th>';
    echo '<th class="text-left p-2">' . __('Date') . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($records as $r) {
        echo '<tr class="border-b border-gray-100">';
        echo '<td class="p-2">' . htmlspecialchars($r['status'] ?? '') . '</td>';
        echo '<td class="p-2">' . htmlspecialchars($r['decision'] ?? '—') . '</td>';
        echo '<td class="p-2">' . htmlspecialchars($r['notes'] ?? '') . '</td>';
        echo '<td class="p-2">' . Format::dateReadable($r['timestampCreated'] ?? '') . '</td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
}

echo '<p class="mt-4"><a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/ratification.php" class="button">' . __('Back') . '</a></p>';
