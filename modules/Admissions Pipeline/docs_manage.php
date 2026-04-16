<?php
/*
Admissions Pipeline — docs_manage.php
Staff: document checklist for a single lead.
Shows all required documents, their status, and allows upload/review.
*/

use Gibbon\Services\Format;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_manage.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$leadID          = intval($_GET['admissionsPipelineLeadID'] ?? 0);
$leadGateway     = $container->get(LeadGateway::class);
$documentGateway = $container->get(DocumentGateway::class);

$lead = $leadGateway->getLeadByID($leadID);
if (empty($lead)) { $page->addError(__('Lead not found.')); return; }

$page->breadcrumbs
    ->add(__('Manage Leads'), 'leads_manage.php')
    ->add(Format::name('', $lead['preferredName'], $lead['surname'], 'Student'),
          'leads_manage_view.php?admissionsPipelineLeadID=' . $leadID)
    ->add(__('Documents'));

// Ensure document rows exist for all applicable types
$applicableTypes = $documentGateway->getDocumentTypesForLead(
    $lead['programmeInterest'],
    null
);
$documentGateway->ensureDocumentRows($leadID, $applicableTypes);

$documents = $documentGateway->getDocumentsForLead($leadID);

// Status badge colours
$statusConfig = [
    'Not Submitted' => ['bg' => '#FEF2F2', 'text' => '#991B1B', 'border' => '#FECACA', 'label' => 'Not submitted'],
    'Uploaded'      => ['bg' => '#EFF6FF', 'text' => '#1E40AF', 'border' => '#BFDBFE', 'label' => 'Uploaded — awaiting review'],
    'Received'      => ['bg' => '#FFFBEB', 'text' => '#92400E', 'border' => '#FDE68A', 'label' => 'Received by staff'],
    'Verified'      => ['bg' => '#F0FDF4', 'text' => '#166534', 'border' => '#BBF7D0', 'label' => 'Verified'],
    'Rejected'      => ['bg' => '#FFF7ED', 'text' => '#9A3412', 'border' => '#FDBA74', 'label' => 'Rejected'],
];

// Summary counts
$summary = [];
foreach ($documents as $doc) {
    $summary[$doc['status']] = ($summary[$doc['status']] ?? 0) + 1;
}
$total      = count($documents);
$verified   = $summary['Verified']      ?? 0;
$outstanding = ($summary['Not Submitted'] ?? 0) + ($summary['Uploaded'] ?? 0) + ($summary['Rejected'] ?? 0);

// Summary bar
echo '<div class="flex gap-3 flex-wrap mb-5 p-3 bg-gray-50 rounded-lg border text-sm">';
echo '<span><strong>' . $total . '</strong> total</span>';
echo '<span class="text-green-700"><strong>' . $verified . '</strong> verified</span>';
if ($outstanding > 0) {
    echo '<span class="text-red-600"><strong>' . $outstanding . '</strong> outstanding</span>';
}
echo '<div class="ml-auto">';
echo '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/docs_report_missing.php" class="text-xs text-blue-600 underline">' . __('Missing docs report') . '</a>';
echo '</div>';
echo '</div>';

if (empty($documents)) {
    $page->addMessage(__('No document types are configured yet. Go to Document Types to set up the required documents for this programme.'));
    return;
}

// Document table
echo '<table class="w-full text-sm border-collapse">';
echo '<thead><tr class="bg-gray-100 text-gray-600 text-xs uppercase">';
echo '<th class="text-left p-2 font-medium">' . __('Document') . '</th>';
echo '<th class="text-left p-2 font-medium">' . __('Status') . '</th>';
echo '<th class="text-left p-2 font-medium">' . __('File') . '</th>';
echo '<th class="text-left p-2 font-medium">' . __('Reviewed by') . '</th>';
echo '<th class="p-2 font-medium">' . __('Actions') . '</th>';
echo '</tr></thead><tbody>';

foreach ($documents as $doc) {
    $cfg    = $statusConfig[$doc['status']] ?? $statusConfig['Not Submitted'];
    $docID  = $doc['admissionsPipelineDocumentID'];
    $isReq  = $doc['required'] === 'Y';

    echo '<tr class="border-b border-gray-100 hover:bg-gray-50">';

    // Document name + required badge
    echo '<td class="p-2 align-top">';
    echo '<div class="font-medium">' . htmlspecialchars($doc['typeName']);
    echo $isReq
        ? ' <span class="text-xs text-red-500">*</span>'
        : ' <span class="text-xs text-gray-400">(optional)</span>';
    echo '</div>';
    if (!empty($doc['typeDescription'])) {
        echo '<div class="text-xs text-gray-400 mt-0.5">' . htmlspecialchars($doc['typeDescription']) . '</div>';
    }
    echo '</td>';

    // Status badge
    echo '<td class="p-2 align-top">';
    echo '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:500;'
       . 'background:' . $cfg['bg'] . ';color:' . $cfg['text'] . ';border:1px solid ' . $cfg['border'] . '">'
       . htmlspecialchars($cfg['label']) . '</span>';
    if ($doc['status'] === 'Rejected' && !empty($doc['rejectionReason'])) {
        echo '<div class="text-xs text-red-500 mt-1">' . htmlspecialchars($doc['rejectionReason']) . '</div>';
    }
    echo '</td>';

    // File info
    echo '<td class="p-2 align-top">';
    if (!empty($doc['filename'])) {
        $sizeStr = $doc['fileSizeKB'] ? round($doc['fileSizeKB'] / 1024, 1) . ' MB' : '';
        echo '<a href="' . $session->get('absoluteURL') . '/modules/Admissions Pipeline/docs_download.php&admissionsPipelineDocumentID=' . $docID
           . '" class="text-blue-600 underline text-xs">'
           . htmlspecialchars($doc['originalFilename'] ?? $doc['filename']) . '</a>';
        if ($sizeStr) echo '<div class="text-xs text-gray-400">' . $sizeStr . '</div>';
        if ($doc['timestampUploaded']) {
            echo '<div class="text-xs text-gray-400">' . Format::dateReadable($doc['timestampUploaded']) . '</div>';
        }
    } else {
        echo '<span class="text-xs text-gray-400">—</span>';
    }
    echo '</td>';

    // Reviewed by
    echo '<td class="p-2 align-top text-xs text-gray-500">';
    echo $doc['reviewedByName'] ?? '—';
    if ($doc['timestampReviewed']) {
        echo '<br>' . Format::dateReadable($doc['timestampReviewed']);
    }
    echo '</td>';

    // Actions
    echo '<td class="p-2 align-top text-right whitespace-nowrap">';
    // Upload button (staff can always upload)
    echo '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/docs_upload.php&admissionsPipelineDocumentID=' . $docID . '&admissionsPipelineLeadID=' . $leadID
       . '" class="text-xs text-blue-600 underline mr-2">' . ($doc['filename'] ? __('Replace') : __('Upload')) . '</a>';
    // Review button (if file exists and not yet verified)
    if (!empty($doc['filename']) && $doc['status'] !== 'Verified') {
        echo '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/docs_review.php&admissionsPipelineDocumentID=' . $docID . '&admissionsPipelineLeadID=' . $leadID
           . '" class="text-xs text-purple-600 underline">' . __('Review') . '</a>';
    }
    echo '</td>';

    echo '</tr>';
}
echo '</tbody></table>';
echo '<p class="text-xs text-gray-400 mt-2">* Required document</p>';
