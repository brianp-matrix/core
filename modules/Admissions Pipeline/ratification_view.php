<?php
/*
Admissions Pipeline — ratification_view.php
View a single ratification record in detail.
*/

use Gibbon\Services\Format;
use Gibbon\Module\AdmissionsPipeline\Domain\RatificationGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/ratification.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$ratificationID = $_GET['admissionsPipelineRatificationID'] ?? '';

if (empty($ratificationID)) {
    $page->addError(__('No ratification record specified.'));
    return;
}

$ratGateway = $container->get(RatificationGateway::class);
$record = $ratGateway->getByID($ratificationID);

if (empty($record)) {
    $page->addError(__('Ratification record not found.'));
    return;
}

$lead = $container->get(LeadGateway::class)->getLeadByID($record['admissionsPipelineLeadID']);

$page->breadcrumbs
    ->add(__('Academic Record Ratification'), 'ratification.php')
    ->add(__('View Record'));

echo '<div class="p-4 bg-white rounded-lg border mb-4">';
echo '<h4 class="font-semibold mb-2">' . __('Ratification Details') . '</h4>';
echo '<table class="text-sm w-full">';
echo '<tr><td class="text-gray-500 pr-4 py-1 w-40">' . __('Student') . '</td><td>' . ($lead ? Format::name('', $lead['preferredName'], $lead['surname'], 'Student') : '—') . '</td></tr>';
echo '<tr><td class="text-gray-500 pr-4 py-1">' . __('Status') . '</td><td>' . htmlspecialchars($record['status'] ?? '') . '</td></tr>';
echo '<tr><td class="text-gray-500 pr-4 py-1">' . __('Academic Year') . '</td><td>' . htmlspecialchars($record['academicYear'] ?? '') . '</td></tr>';
echo '<tr><td class="text-gray-500 pr-4 py-1">' . __('Programme') . '</td><td>' . htmlspecialchars($record['programme'] ?? '') . '</td></tr>';
echo '<tr><td class="text-gray-500 pr-4 py-1">' . __('Decision') . '</td><td>' . htmlspecialchars($record['decision'] ?? '—') . '</td></tr>';
echo '<tr><td class="text-gray-500 pr-4 py-1">' . __('Created') . '</td><td>' . Format::dateReadable($record['timestampCreated'] ?? '') . '</td></tr>';
echo '</table>';
echo '</div>';

if (!empty($record['notes'])) {
    echo '<div class="p-4 bg-gray-50 rounded-lg border mb-4">';
    echo '<h4 class="font-semibold text-sm mb-1">' . __('Notes') . '</h4>';
    echo '<p class="text-sm text-gray-600">' . nl2br(htmlspecialchars($record['notes'])) . '</p>';
    echo '</div>';
}

echo '<p><a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/ratification.php" class="button">' . __('Back') . '</a></p>';
