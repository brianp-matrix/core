<?php
/*
Admissions Pipeline — leads_manage_view.php
Full detail view of a single lead with activity timeline.
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\EligibilityCriteriaGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\EligibilitySubmissionGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_manage.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$admissionsPipelineLeadID = $_GET['admissionsPipelineLeadID'] ?? '';

if (empty($admissionsPipelineLeadID)) {
    $page->addError(__('No lead specified.'));
    return;
}

$leadGateway     = $container->get(LeadGateway::class);
$activityGateway = $container->get(ActivityGateway::class);

$lead = $leadGateway->getLeadByID($admissionsPipelineLeadID);

if (empty($lead)) {
    $page->addError(__('Lead not found.'));
    return;
}

$page->breadcrumbs
    ->add(__('Manage Leads'), 'leads_manage.php')
    ->add(Format::name('', $lead['preferredName'], $lead['surname'], 'Student'));

// --- Return messages ---
$page->return->addReturns([
    'success0' => __('Lead saved successfully.'),
    'success1' => __('Status updated successfully.'),
    'success2' => __('Note added successfully.'),
    'error5'   => __('Status could not be updated.'),
]);

// ---- Lead summary card ----
$statusColours = [
    'New'                 => '#6B7280',
    'Contacted'           => '#2563EB',
    'Interested'          => '#7C3AED',
    'Eligibility Pending' => '#F59E0B',
    'Eligible'            => '#10B981',
    'Visit/Interview'     => '#D97706',
    'Applied'             => '#059669',
    'Withdrawn'           => '#DC2626',
];
$colour = $statusColours[$lead['status']] ?? '#6B7280';

echo '<div class="flex flex-wrap gap-4 mb-4 p-4 bg-white rounded-lg border">';
echo '<div class="flex-1">';
echo '<h3 class="text-lg font-semibold">' . Format::name('', $lead['preferredName'], $lead['surname'], 'Student') . '</h3>';
echo '<p class="text-sm text-gray-500">' . htmlspecialchars($lead['email']) . ' &bull; ' . htmlspecialchars($lead['phone']) . '</p>';
echo '<p class="text-sm mt-1"><strong>' . __('Programme:') . '</strong> ' . htmlspecialchars($lead['programmeInterest']) . ' &bull; <strong>' . __('Intake:') . '</strong> ' . htmlspecialchars($lead['intakeYear']) . '</p>';
echo '<p class="text-sm mt-1"><strong>' . __('Source:') . '</strong> ' . htmlspecialchars($lead['source']) . ' &bull; <strong>' . __('Owner:') . '</strong> ' . htmlspecialchars($lead['ownerName'] ?? '—') . '</p>';
echo '<p class="text-sm mt-1"><strong>' . __('Enquiry date:') . '</strong> ' . Format::dateReadable($lead['timestampCreated']) . '</p>';
if (!empty($lead['gibbonAdmissionsApplicationID'])) {
    echo '<p class="text-sm mt-2 text-green-700 font-semibold">' . __('Converted to formal application.') . '</p>';
}

// Applicant tracking link
$enquiryToken = $pdo->selectOne(
    "SELECT token FROM admissionsPipelineWebEnquiry WHERE admissionsPipelineLeadID = :id AND status = 'Linked' LIMIT 1",
    ['id' => $admissionsPipelineLeadID]
);
if (!is_array($enquiryToken)) {
    $trackingToken = $enquiryToken ?: '';
} else {
    $trackingToken = $enquiryToken['token'] ?? '';
}

if (!empty($trackingToken)) {
    $trackingURL = $session->get('absoluteURL') . '/modules/' . rawurlencode('Admissions Pipeline') . '/leads_applicant_view.php?token=' . urlencode($trackingToken);
    echo '<p class="text-sm mt-2"><strong>' . __('Tracking link:') . '</strong> <a href="' . htmlspecialchars($trackingURL) . '" target="_blank" class="text-blue-600 underline text-xs" style="word-break:break-all">' . htmlspecialchars($trackingURL) . '</a></p>';
}

echo '</div>';
echo '<div>';
echo '<span style="display:inline-block;padding:6px 14px;border-radius:6px;font-size:13px;font-weight:600;background:' . $colour . '20;color:' . $colour . ';border:1px solid ' . $colour . '40">'
   . htmlspecialchars($lead['status']) . '</span>';
echo '</div>';
echo '</div>';

// --- Document completion summary (inline badge) ---
$docSummary = $pdo->select(
    "SELECT doc.status, COUNT(*) AS total
     FROM admissionsPipelineDocument AS doc
     WHERE doc.admissionsPipelineLeadID = :id
     GROUP BY doc.status",
    ['id' => $admissionsPipelineLeadID]
)->fetchAll();

$templateCount = $pdo->selectOne(
    "SELECT COUNT(*) AS total FROM admissionsPipelineDocumentTemplate WHERE active = 'Y'",
    []
)['total'] ?? 0;

if ($templateCount > 0) {
    $byDocStatus = array_column($docSummary, 'total', 'status');
    $verified = (int)($byDocStatus['Verified'] ?? 0);
    $uploaded = (int)($byDocStatus['Uploaded'] ?? 0) + (int)($byDocStatus['Received'] ?? 0);
    $rejected = (int)($byDocStatus['Rejected'] ?? 0);
    $missing  = $templateCount - array_sum($byDocStatus);

    echo '<div style="margin-bottom:12px;padding:10px 14px;background:var(--color-background-secondary,#f9fafb);border:1px solid #e5e7eb;border-radius:8px;display:flex;align-items:center;gap:16px;flex-wrap:wrap">';
    echo '<strong style="font-size:13px">' . __('Documents:') . '</strong> ';
    echo '<span style="font-size:12px;color:#059669">' . $verified . ' ' . __('verified') . '</span> &bull; ';
    echo '<span style="font-size:12px;color:#7C3AED">' . $uploaded . ' ' . __('awaiting review') . '</span> &bull; ';
    if ($rejected > 0) echo '<span style="font-size:12px;color:#DC2626">' . $rejected . ' ' . __('rejected') . '</span> &bull; ';
    echo '<span style="font-size:12px;color:#D97706">' . $missing . ' ' . __('not submitted') . '</span>';
    echo ' &nbsp;<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/docs_lead.php&admissionsPipelineLeadID=' . $admissionsPipelineLeadID . '" style="font-size:12px;color:#2563EB">' . __('Manage documents →') . '</a>';
    echo '</div>';
}

// Eligibility status section
$eligibilityCriteriaGateway  = $container->get(EligibilityCriteriaGateway::class);
$eligibilitySubmissionGateway = $container->get(EligibilitySubmissionGateway::class);

$activeCriteriaCount = $eligibilityCriteriaGateway->getActiveCriteriaCount($lead['programmeInterest'] ?? '');
$eligibilitySubmission = $eligibilitySubmissionGateway->getLatestByLead($admissionsPipelineLeadID);

if ($activeCriteriaCount > 0) {
    $eligResult = $eligibilitySubmission['result'] ?? null;
    $eligColours = [
        'Eligible'        => ['#d1fae5', '#065f46'],
        'Ineligible'      => ['#fee2e2', '#991b1b'],
        'Review Required' => ['#fef3c7', '#92400e'],
        'Pending'         => ['#e5e7eb', '#6B7280'],
    ];
    $ec = $eligColours[$eligResult] ?? ['#e5e7eb', '#6B7280'];

    echo '<div style="margin-bottom:12px;padding:10px 14px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;display:flex;align-items:center;gap:12px;flex-wrap:wrap">';
    echo '<strong style="font-size:13px">' . __('Eligibility:') . '</strong> ';
    if ($eligResult) {
        echo '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500;background:' . $ec[0] . ';color:' . $ec[1] . '">'
             . htmlspecialchars($eligResult) . '</span>';
        if (!empty($eligibilitySubmission['flaggedForReview']) && $eligibilitySubmission['flaggedForReview'] === 'Y') {
            echo ' <span style="font-size:11px;color:#92400e">(spot-check flagged)</span>';
        }
        echo ' <span style="font-size:11px;color:#6B7280">(' . htmlspecialchars($eligibilitySubmission['reviewMode'] ?? '') . ' mode)</span>';
    } else {
        echo '<span style="font-size:12px;color:#6B7280">' . __('Not yet assessed') . '</span>';
    }
    echo '</div>';
}

// Determine if conversion should be gated
$canConvert = true;
if ($activeCriteriaCount > 0) {
    $canConvert = !empty($eligibilitySubmission) && $eligibilitySubmission['result'] === 'Eligible';
}

// Action buttons
echo '<div class="flex gap-2 mb-6">';
echo '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_manage_edit.php&admissionsPipelineLeadID=' . $admissionsPipelineLeadID . '" class="button">' . __('Edit Lead') . '</a>';
if (empty($lead['gibbonAdmissionsApplicationID']) && $canConvert && isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_convert.php')) {
    echo '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_convert.php&admissionsPipelineLeadID=' . $admissionsPipelineLeadID . '" class="button">' . __('Convert to Application') . '</a>';
} elseif (empty($lead['gibbonAdmissionsApplicationID']) && !$canConvert) {
    echo '<span class="button" style="opacity:0.5;cursor:not-allowed" title="' . __('Lead must pass eligibility before conversion') . '">' . __('Convert to Application') . '</span>';
}
echo '</div>';

// ---- Quick status change form ----
$statusForm = Form::create('changeStatus', $session->get('absoluteURL') . '/modules/Admissions Pipeline/leads_statusProcess.php');
$statusForm->setTitle(__('Update Status'));
$statusForm->addHiddenValue('address', $session->get('address'));
$statusForm->addHiddenValue('admissionsPipelineLeadID', $admissionsPipelineLeadID);

$row = $statusForm->addRow();
    $row->addLabel('status', __('New status'));
    $row->addSelect('status')->fromArray([
        'New'                 => 'New',
        'Contacted'           => 'Contacted',
        'Interested'          => 'Interested',
        'Eligibility Pending' => 'Eligibility Pending',
        'Eligible'            => 'Eligible',
        'Visit/Interview'     => 'Visit/Interview',
        'Applied'             => 'Applied',
        'Withdrawn'           => 'Withdrawn',
    ])->required()->selected($lead['status']);

$row = $statusForm->addRow();
    $row->addLabel('statusNote', __('Note (optional)'));
    $row->addTextField('statusNote')->maxLength(255);

$row = $statusForm->addRow();
    $row->addSubmit(__('Update Status'));

echo $statusForm->getOutput();

// ---- Add note form ----
$noteForm = Form::create('addNote', $session->get('absoluteURL') . '/modules/Admissions Pipeline/leads_noteProcess.php');
$noteForm->setTitle(__('Add Note / Activity'));
$noteForm->addHiddenValue('address', $session->get('address'));
$noteForm->addHiddenValue('admissionsPipelineLeadID', $admissionsPipelineLeadID);

$row = $noteForm->addRow();
    $row->addLabel('activityType', __('Type'));
    $row->addSelect('activityType')->fromArray([
        'Note'  => __('Note'),
        'Email' => __('Email sent'),
        'Phone' => __('Phone call'),
        'Visit' => __('Visit/Interview'),
    ])->required()->selected('Note');

$row = $noteForm->addRow();
    $row->addLabel('detail', __('Details'));
    $row->addTextArea('detail')->required()->setRows(3);

$row = $noteForm->addRow();
    $row->addSubmit(__('Add Note'));

echo $noteForm->getOutput();

// ---- Activity timeline ----
$activities = $activityGateway->getActivitiesForLead($admissionsPipelineLeadID);

echo '<h3 class="text-base font-semibold mt-6 mb-3">' . __('Activity Log') . '</h3>';
if (empty($activities)) {
    echo '<p class="text-gray-500 text-sm">' . __('No activity recorded yet.') . '</p>';
} else {
    echo '<div class="space-y-2">';
    foreach ($activities as $act) {
        $typeIcon = [
            'Note'         => '&#128203;',
            'Email'        => '&#128140;',
            'Phone'        => '&#128222;',
            'Visit'        => '&#127979;',
            'Status Change'=> '&#8594;',
            'Conversion'   => '&#9989;',
        ][$act['type']] ?? '&#8226;';

        echo '<div class="flex gap-3 p-3 bg-gray-50 rounded border border-gray-200">';
        echo '<div class="text-lg leading-none mt-0.5">' . $typeIcon . '</div>';
        echo '<div class="flex-1">';
        echo '<p class="text-sm">' . nl2br(htmlspecialchars($act['detail'])) . '</p>';
        if ($act['type'] === 'Status Change') {
            echo '<p class="text-xs text-gray-400 mt-1">'
               . htmlspecialchars($act['statusFrom']) . ' &rarr; ' . htmlspecialchars($act['statusTo'])
               . '</p>';
        }
        echo '<p class="text-xs text-gray-400 mt-1">'
           . htmlspecialchars($act['staffName'] ?? '—') . ' &bull; '
           . Format::dateTimeReadable($act['timestamp'])
           . '</p>';
        echo '</div>';
        echo '</div>';
    }
    echo '</div>';
}
