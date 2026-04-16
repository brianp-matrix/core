<?php
/*
Admissions Pipeline — docs_lead.php
Staff view: full document checklist for a single lead.
Shows all applicable templates with current status, upload info, and review actions.
*/

use Gibbon\Services\Format;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentTemplateGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;
use Gibbon\Module\AdmissionsPipeline\DocumentHelper;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_lead.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$leadID = intval($_GET['admissionsPipelineLeadID'] ?? 0);
if (!$leadID) { $page->addError(__('No lead specified.')); return; }

$leadGateway     = $container->get(LeadGateway::class);
$templateGateway = $container->get(DocumentTemplateGateway::class);
$docGateway      = $container->get(DocumentGateway::class);

$lead = $leadGateway->getLeadByID($leadID);
if (empty($lead)) { $page->addError(__('Lead not found.')); return; }

$page->breadcrumbs
    ->add(__('Manage Leads'), 'leads_manage.php')
    ->add(Format::name('', $lead['preferredName'], $lead['surname'], 'Student'), 'leads_manage_view.php?admissionsPipelineLeadID=' . $leadID)
    ->add(__('Documents'));

$page->return->addReturns([
    'success0' => __('Document status updated.'),
    'success1' => __('Document uploaded successfully.'),
    'success2' => __('Document deleted.'),
    'error5'   => __('File upload failed — please check file type and size.'),
    'error6'   => __('Could not save the document record.'),
]);

$templates = $templateGateway->getTemplatesForLead($lead);
$checklist = $docGateway->getChecklistForLead($leadID, $templates);

// Summary counts
$summary = $docGateway->getSummaryForLead($leadID);
$byStatus = array_column($summary, 'total', 'status');
$totalRequired  = count(array_filter($checklist, fn($r) => $r['isRequired'] === 'Y'));
$totalVerified  = $byStatus['Verified'] ?? 0;
$totalUploaded  = ($byStatus['Uploaded'] ?? 0) + ($byStatus['Received'] ?? 0);
$totalRejected  = $byStatus['Rejected'] ?? 0;
$totalMissing   = count(array_filter($checklist, fn($r) => $r['isRequired'] === 'Y' && $r['status'] === 'Not Submitted'));

// --- Summary bar ---
echo '<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px">';
foreach ([
    ['label' => 'Total items',  'value' => count($checklist), 'colour' => '#6B7280'],
    ['label' => 'Verified',     'value' => $totalVerified,    'colour' => '#059669'],
    ['label' => 'Awaiting review','value'=> $totalUploaded,   'colour' => '#7C3AED'],
    ['label' => 'Rejected',     'value' => $totalRejected,    'colour' => '#DC2626'],
    ['label' => 'Missing (required)', 'value' => $totalMissing, 'colour' => '#D97706'],
] as $stat) {
    echo '<div style="flex:1;min-width:100px;padding:10px 14px;border:1px solid #e5e7eb;border-radius:8px;background:var(--color-background-secondary,#f9fafb)">';
    echo '<div style="font-size:22px;font-weight:600;color:' . $stat['colour'] . '">' . $stat['value'] . '</div>';
    echo '<div style="font-size:11px;color:#6b7280;margin-top:2px">' . htmlspecialchars($stat['label']) . '</div>';
    echo '</div>';
}
echo '</div>';

if (empty($checklist)) {
    $page->addMessage(__('No document templates are configured for this lead\'s programme. Add templates under Documents → Document Templates.'));
    return;
}

// --- Checklist table ---
echo '<table style="width:100%;border-collapse:collapse;font-size:13px">';
echo '<thead>';
echo '<tr style="border-bottom:2px solid #e5e7eb">';
echo '<th style="text-align:left;padding:8px 10px;font-size:11px;font-weight:500;color:#6b7280;text-transform:uppercase">' . __('Document') . '</th>';
echo '<th style="text-align:left;padding:8px 10px;font-size:11px;font-weight:500;color:#6b7280;text-transform:uppercase">' . __('Status') . '</th>';
echo '<th style="text-align:left;padding:8px 10px;font-size:11px;font-weight:500;color:#6b7280;text-transform:uppercase">' . __('File') . '</th>';
echo '<th style="text-align:left;padding:8px 10px;font-size:11px;font-weight:500;color:#6b7280;text-transform:uppercase">' . __('Reviewed') . '</th>';
echo '<th style="text-align:right;padding:8px 10px;font-size:11px;font-weight:500;color:#6b7280;text-transform:uppercase">' . __('Actions') . '</th>';
echo '</tr>';
echo '</thead><tbody>';

foreach ($checklist as $row) {
    $docID      = $row['admissionsPipelineDocumentID'];
    $templateID = $row['admissionsPipelineDocumentTemplateID'];
    $hasFile    = !empty($row['filename']);

    echo '<tr style="border-bottom:1px solid #f3f4f6">';

    // Document name + required flag + description
    echo '<td style="padding:10px">';
    echo '<div style="font-weight:500">' . htmlspecialchars($row['templateName']) . '</div>';
    if ($row['isRequired'] === 'Y') {
        echo '<span style="font-size:11px;color:#DC2626">Required</span>';
    } else {
        echo '<span style="font-size:11px;color:#9CA3AF">Optional</span>';
    }
    if (!empty($row['templateDescription'])) {
        echo '<div style="font-size:11px;color:#6B7280;margin-top:2px">' . htmlspecialchars($row['templateDescription']) . '</div>';
    }
    echo '</td>';

    // Status badge
    echo '<td style="padding:10px">' . DocumentHelper::statusBadge($row['status']);
    if (!empty($row['rejectionReason'])) {
        echo '<div style="font-size:11px;color:#DC2626;margin-top:4px">' . htmlspecialchars($row['rejectionReason']) . '</div>';
    }
    if (!empty($row['staffNotes'])) {
        echo '<div style="font-size:11px;color:#6B7280;margin-top:2px;font-style:italic">' . htmlspecialchars($row['staffNotes']) . '</div>';
    }
    echo '</td>';

    // File info
    echo '<td style="padding:10px">';
    if ($hasFile) {
        echo '<a href="' . $session->get('absoluteURL') . '/modules/Admissions Pipeline/docs_lead_download.php&admissionsPipelineDocumentID=' . $docID . '" '
           . 'style="color:#2563EB;text-decoration:underline;font-size:12px">'
           . htmlspecialchars($row['originalFilename'] ?? $row['filename']) . '</a>';
        echo '<div style="font-size:11px;color:#9CA3AF">';
        if ($row['fileSizeKB']) echo round($row['fileSizeKB'] / 1024, 1) . ' MB &bull; ';
        if ($row['timestampUploaded']) echo Format::dateReadable($row['timestampUploaded']);
        echo '</div>';
    } else {
        echo '<span style="color:#9CA3AF;font-size:12px">—</span>';
    }
    echo '</td>';

    // Reviewer + date
    echo '<td style="padding:10px;font-size:12px;color:#6B7280">';
    if (!empty($row['reviewerName'])) {
        echo htmlspecialchars($row['reviewerName']);
        if ($row['timestampReviewed']) echo '<br>' . Format::dateReadable($row['timestampReviewed']);
    } else {
        echo '—';
    }
    echo '</td>';

    // Actions
    echo '<td style="padding:10px;text-align:right;white-space:nowrap">';

    // Upload button (staff can always upload/replace)
    echo '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/docs_lead_upload.php'
       . '&admissionsPipelineLeadID=' . $leadID . '&admissionsPipelineDocumentTemplateID=' . $templateID . '" '
       . 'style="margin-right:6px;font-size:12px" class="button">'
       . ($hasFile ? __('Replace') : __('Upload')) . '</a>';

    // Review button (only if file uploaded)
    if ($hasFile) {
        echo '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/docs_lead_review.php'
           . '&admissionsPipelineDocumentID=' . $docID . '&admissionsPipelineLeadID=' . $leadID . '" '
           . 'style="font-size:12px" class="button">' . __('Review') . '</a>';
    }

    echo '</td>';
    echo '</tr>';
}

echo '</tbody></table>';
echo '<p style="margin-top:16px"><a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_manage_view.php&admissionsPipelineLeadID=' . $leadID . '" class="button">' . __('Back to lead') . '</a></p>';
