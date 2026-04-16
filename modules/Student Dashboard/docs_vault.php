<?php
/*
Student Dashboard module — docs_vault.php
Consolidated document view: admissions pipeline docs + personal documents in one place.
*/

use Gibbon\Services\Format;
use Gibbon\Module\StudentDashboard\Domain\StudentSummaryGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Student Dashboard/dashboard_view.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$gibbonPersonID     = $_GET['gibbonPersonID'] ?? '';
$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');

if (empty($gibbonPersonID)) {
    $page->addError(__('No student specified.'));
    return;
}

$summaryGateway = $container->get(StudentSummaryGateway::class);
$student = $summaryGateway->getStudentSummary($gibbonPersonID, $gibbonSchoolYearID);

if (empty($student)) {
    $page->addError(__('Student not found.'));
    return;
}

$page->breadcrumbs
    ->add(__('Student Dashboard'), 'dashboard_view.php')
    ->add(Format::name('', $student['preferredName'], $student['surname'], 'Student'), 'dashboard_view.php&gibbonPersonID=' . $gibbonPersonID)
    ->add(__('Document Vault'));

// Back to dashboard
echo '<div class="mb-4">';
echo '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Student Dashboard/dashboard_view.php&gibbonPersonID=' . $gibbonPersonID . '" class="button">' . __('Back to Dashboard') . '</a>';
echo '</div>';

// ---- Admissions Pipeline Documents ----

$pipelineDocs = $pdo->select(
    "SELECT doc.admissionsPipelineDocumentID, doc.status, doc.filename, doc.originalFilename,
            doc.mimeType, doc.fileSizeKB, doc.rejectionReason, doc.staffNotes,
            doc.timestampUploaded, doc.timestampReviewed,
            tpl.name AS templateName, tpl.description AS templateDescription, tpl.isRequired,
            CONCAT(uploader.preferredName, ' ', uploader.surname) AS uploaderName,
            CONCAT(reviewer.preferredName, ' ', reviewer.surname) AS reviewerName
     FROM admissionsPipelineDocument AS doc
     JOIN admissionsPipelineLead AS pLead ON pLead.admissionsPipelineLeadID = doc.admissionsPipelineLeadID
     LEFT JOIN admissionsPipelineDocumentTemplate AS tpl ON tpl.admissionsPipelineDocumentTemplateID = doc.admissionsPipelineDocumentTemplateID
     LEFT JOIN gibbonPerson AS uploader ON uploader.gibbonPersonID = doc.gibbonPersonIDUploaded
     LEFT JOIN gibbonPerson AS reviewer ON reviewer.gibbonPersonID = doc.gibbonPersonIDReviewed
     WHERE pLead.gibbonPersonIDStudent = :gibbonPersonID
     ORDER BY tpl.sortOrder, tpl.name",
    ['gibbonPersonID' => $gibbonPersonID]
)->fetchAll();

$statusColours = [
    'Not Submitted' => '#D97706',
    'Uploaded'      => '#7C3AED',
    'Received'      => '#2563EB',
    'Verified'      => '#059669',
    'Rejected'      => '#DC2626',
];

echo '<h3 class="text-base font-semibold mb-3">' . __('Admissions Documents') . '</h3>';

if (empty($pipelineDocs)) {
    echo '<p class="text-gray-500 text-sm mb-6">' . __('No admissions documents linked to this student.') . '</p>';
} else {
    // Summary badges
    $byStatus = [];
    foreach ($pipelineDocs as $doc) {
        $byStatus[$doc['status']] = ($byStatus[$doc['status']] ?? 0) + 1;
    }
    echo '<div style="margin-bottom:12px;padding:10px 14px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;display:flex;align-items:center;gap:16px;flex-wrap:wrap">';
    foreach ($byStatus as $status => $count) {
        $c = $statusColours[$status] ?? '#6B7280';
        echo '<span style="font-size:12px;color:' . $c . '">' . $count . ' ' . __($status) . '</span>';
    }
    echo '</div>';

    echo '<div class="space-y-2 mb-6">';
    foreach ($pipelineDocs as $doc) {
        $c = $statusColours[$doc['status']] ?? '#6B7280';
        $reqTag = ($doc['isRequired'] === 'Y') ? ' <span class="text-xs text-red-500">[' . __('Required') . ']</span>' : '';

        echo '<div class="flex gap-3 p-3 rounded border border-gray-200 bg-white">';
        echo '<div class="text-lg leading-none mt-0.5">&#128196;</div>';
        echo '<div class="flex-1">';
        echo '<p class="text-sm font-semibold">' . htmlspecialchars($doc['templateName'] ?? __('Document')) . $reqTag . '</p>';
        if (!empty($doc['templateDescription'])) {
            echo '<p class="text-xs text-gray-500">' . htmlspecialchars($doc['templateDescription']) . '</p>';
        }
        if (!empty($doc['originalFilename'])) {
            echo '<p class="text-xs text-gray-600 mt-1">' . __('File:') . ' ' . htmlspecialchars($doc['originalFilename']);
            if (!empty($doc['fileSizeKB'])) {
                echo ' (' . round($doc['fileSizeKB'] / 1024, 1) . ' MB)';
            }
            echo '</p>';
        }
        if ($doc['status'] === 'Rejected' && !empty($doc['rejectionReason'])) {
            echo '<p class="text-xs text-red-600 mt-1">' . __('Rejection reason:') . ' ' . htmlspecialchars($doc['rejectionReason']) . '</p>';
        }
        if (!empty($doc['staffNotes'])) {
            echo '<p class="text-xs text-gray-500 mt-1">' . __('Staff notes:') . ' ' . htmlspecialchars($doc['staffNotes']) . '</p>';
        }

        echo '<p class="text-xs text-gray-400 mt-1">';
        if (!empty($doc['uploaderName']) && !empty($doc['timestampUploaded'])) {
            echo __('Uploaded by') . ' ' . htmlspecialchars($doc['uploaderName']) . ' ' . Format::dateTimeReadable($doc['timestampUploaded']);
        }
        if (!empty($doc['reviewerName']) && !empty($doc['timestampReviewed'])) {
            echo ' &bull; ' . __('Reviewed by') . ' ' . htmlspecialchars($doc['reviewerName']) . ' ' . Format::dateTimeReadable($doc['timestampReviewed']);
        }
        echo '</p>';

        echo '</div>';

        // Status badge
        echo '<div>';
        echo '<span style="display:inline-block;padding:4px 10px;border-radius:4px;font-size:11px;font-weight:600;background:' . $c . '20;color:' . $c . ';border:1px solid ' . $c . '40">'
           . htmlspecialchars(__($doc['status'])) . '</span>';
        echo '</div>';

        echo '</div>';
    }
    echo '</div>';
}

// ---- Personal Documents (from core Gibbon) ----

$personalDocs = $pdo->select(
    "SELECT pd.gibbonPersonalDocumentID, pdt.name AS typeName, pdt.description AS typeDescription,
            pd.document AS docNumber, pd.documentExpiry, pd.country,
            pd.dateIssue, pd.filePath
     FROM gibbonPersonalDocument AS pd
     JOIN gibbonPersonalDocumentType AS pdt ON pdt.gibbonPersonalDocumentTypeID = pd.gibbonPersonalDocumentTypeID
     WHERE pd.foreignTable = 'gibbonPerson' AND pd.foreignTableID = :gibbonPersonID
     ORDER BY pdt.sequenceNumber, pdt.name",
    ['gibbonPersonID' => $gibbonPersonID]
)->fetchAll();

echo '<h3 class="text-base font-semibold mb-3">' . __('Personal Documents') . '</h3>';

if (empty($personalDocs)) {
    echo '<p class="text-gray-500 text-sm">' . __('No personal documents on file.') . '</p>';
} else {
    echo '<div class="space-y-2">';
    foreach ($personalDocs as $doc) {
        $expired = (!empty($doc['documentExpiry']) && $doc['documentExpiry'] < date('Y-m-d'));
        $expiryColor = $expired ? '#DC2626' : '#059669';

        echo '<div class="flex gap-3 p-3 rounded border border-gray-200 bg-white">';
        echo '<div class="text-lg leading-none mt-0.5">&#128209;</div>';
        echo '<div class="flex-1">';
        echo '<p class="text-sm font-semibold">' . htmlspecialchars($doc['typeName']) . '</p>';

        $details = [];
        if (!empty($doc['docNumber'])) {
            $details[] = __('Number:') . ' ' . htmlspecialchars($doc['docNumber']);
        }
        if (!empty($doc['country'])) {
            $details[] = __('Country:') . ' ' . htmlspecialchars($doc['country']);
        }
        if (!empty($doc['dateIssue'])) {
            $details[] = __('Issued:') . ' ' . Format::date($doc['dateIssue']);
        }
        if (!empty($details)) {
            echo '<p class="text-xs text-gray-600 mt-0.5">' . implode(' &bull; ', $details) . '</p>';
        }

        if (!empty($doc['documentExpiry'])) {
            echo '<p class="text-xs mt-0.5" style="color:' . $expiryColor . '">';
            echo ($expired ? __('Expired:') : __('Expires:')) . ' ' . Format::date($doc['documentExpiry']);
            echo '</p>';
        }

        if (!empty($doc['filePath'])) {
            echo '<p class="text-xs mt-1"><a href="' . $session->get('absoluteURL') . '/' . htmlspecialchars($doc['filePath']) . '" target="_blank" class="text-blue-600">' . __('View Document') . '</a></p>';
        }

        echo '</div>';
        echo '</div>';
    }
    echo '</div>';
}
