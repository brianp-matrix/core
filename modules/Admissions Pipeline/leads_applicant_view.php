<?php
/*
Admissions Pipeline — leads_applicant_view.php
Self-service view for applicants/prospects.
Access via token (no login required) OR via logged-in student/parent role.
Shows current pipeline status and any public notes from admissions staff.
*/

use Gibbon\Services\Format;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentTemplateGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;
use Gibbon\Module\AdmissionsPipeline\DocumentHelper;

// Bootstrap Gibbon if accessed directly (token-based access bypasses index.php)
$standalone = !isset($container);
if ($standalone) {
    require realpath(__DIR__ . '/../../') . '/gibbon.php';
    $session = $container->get('session');
    $pdo = $container->get('db');
    $connection2 = $pdo->getConnection();
    $guid = $gibbon->guid();
}

// Helper for standalone error/message rendering
$showError = function ($msg) use ($standalone, &$page) {
    if ($standalone) {
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Application Status</title>'
           . '<style>body{font-family:system-ui,sans-serif;max-width:560px;margin:60px auto;padding:0 20px;color:#1f2937}.error{background:#FEF2F2;border:1px solid #FCA5A5;color:#991B1B;padding:12px 16px;border-radius:8px;font-size:14px}.msg{background:#EFF6FF;border:1px solid #93C5FD;color:#1E40AF;padding:12px 16px;border-radius:8px;font-size:14px}</style></head><body>';
        echo '<div class="error">' . htmlspecialchars($msg) . '</div></body></html>';
        exit;
    }
    $page->addError(__($msg));
    return;
};

$leadGateway     = $container->get(LeadGateway::class);
$activityGateway = $container->get(ActivityGateway::class);
$settingGateway  = $container->get(SettingGateway::class);

$lead = null;
$token = $_GET['token'] ?? '';

// --- Token-based access (no login required) ---
if (!empty($token)) {
    // Token access must be enabled in settings
    $tokenAccess = $settingGateway->getSettingByScope('Admissions Pipeline', 'applicantTokenAccess') === 'Y';
    if (!$tokenAccess) {
        $showError('Token-based access is not currently enabled.');
        return;
    }
    $lead = $leadGateway->getLeadByToken($token);
    if (empty($lead)) {
        $showError('Your access link is invalid or has expired. Please contact the admissions office.');
        return;
    }
}
// --- Logged-in applicant/student access ---
else {
    if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_applicant_view.php')) {
        $showError('You do not have access to this action.');
        return;
    }
    // Find lead linked to logged-in person's email
    $personEmail = $session->get('email');
    if (!empty($personEmail)) {
        $lead = $pdo->selectOne(
            "SELECT * FROM admissionsPipelineLead WHERE email = :email AND gibbonSchoolYearID = :yr ORDER BY timestampCreated DESC LIMIT 1",
            ['email' => $personEmail, 'yr' => $session->get('gibbonSchoolYearID')]
        );
    }
    if (empty($lead)) {
        if ($standalone) {
            $showError('No active enquiry was found linked to your account.');
        } else {
            $page->addMessage(__('No active enquiry was found linked to your account. If you have submitted an enquiry, please allow some time for our admissions team to process it.'));
        }
        return;
    }
}

// Standalone mode: wrap in HTML shell
if ($standalone) {
    $orgName = $session->get('organisationName') ?: '';
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . htmlspecialchars($orgName) . ' — Application Status</title>';
    echo '<style>*{box-sizing:border-box}body{font-family:system-ui,sans-serif;max-width:640px;margin:40px auto;padding:0 20px;color:#1f2937}h3{margin-bottom:8px}a{color:#2563EB}</style>';
    echo '</head><body>';
    if ($orgName) echo '<p style="font-size:12px;color:#9CA3AF;margin-bottom:24px">' . htmlspecialchars($orgName) . '</p>';
} else {
    $page->breadcrumbs->add(__('My Application Status'));
}

// --- Applicant-facing journey stages ---
// These are the steps the applicant sees — simplified from internal statuses.
// Each journey step maps to one or more internal lead statuses.

// Check eligibility state for this lead
$hasEligibilityCriteria = (int) $pdo->selectOne(
    "SELECT COUNT(*) FROM admissionsPipelineEligibilityCriteria WHERE active = 'Y' AND (programme IS NULL OR programme = '' OR programme = :prog)",
    ['prog' => $lead['programmeInterest'] ?? '']
) > 0;

$eligSubmission = null;
$eligResult = null;
if ($hasEligibilityCriteria) {
    $eligSubmission = $pdo->selectOne(
        "SELECT result FROM admissionsPipelineEligibilitySubmission WHERE admissionsPipelineLeadID = :id ORDER BY timestampCreated DESC LIMIT 1",
        ['id' => $lead['admissionsPipelineLeadID']]
    );
    $eligResult = $eligSubmission['result'] ?? null;
}

// Check board decision
$boardDecision = $pdo->selectOne(
    "SELECT decision FROM admissionsPipelineBoardDecision WHERE admissionsPipelineLeadID = :id ORDER BY timestampCreated DESC LIMIT 1",
    ['id' => $lead['admissionsPipelineLeadID']]
);
$decision = $boardDecision['decision'] ?? null;

// Build the journey steps
$journey = [];
$journey[] = ['key' => 'interest',     'label' => 'Register Interest'];
if ($hasEligibilityCriteria) {
    $journey[] = ['key' => 'eligibility', 'label' => 'Eligibility'];
}
$journey[] = ['key' => 'application',  'label' => 'Application'];
$journey[] = ['key' => 'review',       'label' => 'Review'];
$journey[] = ['key' => 'decision',     'label' => 'Decision'];
$journey[] = ['key' => 'enrolment',    'label' => 'Enrolment'];

// Determine which journey step is current/completed
$isWithdrawn = $lead['status'] === 'Withdrawn';
$currentStep = 'interest'; // default
$statusDesc  = 'Your interest has been registered with our admissions team.';

if ($isWithdrawn) {
    $statusDesc = 'This enquiry has been withdrawn. Please contact the admissions office if you believe this is an error.';
} elseif (!empty($decision) && in_array($decision, ['Conditional Offer', 'Unconditional Offer', 'Enrolled'])) {
    if ($decision === 'Enrolled') {
        $currentStep = 'enrolment';
        $statusDesc  = 'Congratulations! You have been enrolled in the programme.';
    } else {
        $currentStep = 'decision';
        $statusDesc  = 'A decision has been made on your application. Please check your email for details.';
    }
} elseif (!empty($decision) && $decision === 'Rejected') {
    $currentStep = 'decision';
    $statusDesc  = 'Unfortunately your application was not successful. Please contact admissions for more information.';
} elseif ($lead['status'] === 'Applied') {
    if (!empty($decision) && !in_array($decision, ['Pending Review'])) {
        $currentStep = 'review';
        $statusDesc  = 'Your application is being reviewed by the admissions board.';
    } else {
        $currentStep = 'application';
        $statusDesc  = 'Your formal application has been submitted and is under review.';
    }
} elseif (in_array($lead['status'], ['Eligible', 'Visit/Interview'])) {
    $currentStep = $hasEligibilityCriteria ? 'eligibility' : 'interest';
    $statusDesc  = 'You meet the eligibility criteria. You may now proceed to the formal application.';
} elseif ($lead['status'] === 'Eligibility Pending') {
    $currentStep = 'eligibility';
    $statusDesc  = 'Your eligibility assessment is being reviewed by our admissions team.';
} elseif (in_array($lead['status'], ['Interested', 'Contacted'])) {
    $currentStep = 'interest';
    if ($hasEligibilityCriteria && empty($eligResult)) {
        $statusDesc = 'Your interest has been registered. Please complete the eligibility check below to proceed.';
    } else {
        $statusDesc = 'Your interest has been registered with our admissions team.';
    }
}

// Find current step index
$currentStepIdx = 0;
foreach ($journey as $i => $step) {
    if ($step['key'] === $currentStep) {
        $currentStepIdx = $i;
        break;
    }
}

// --- Progress bar ---
echo '<div style="margin-bottom:24px">';
echo '<h3 style="font-size:16px;font-weight:600;margin-bottom:12px">' . __('Your application progress') . '</h3>';

echo '<div style="display:flex;align-items:center;gap:0;margin-bottom:16px;overflow-x:auto">';
foreach ($journey as $i => $step) {
    $done    = !$isWithdrawn && $i < $currentStepIdx;
    $current = !$isWithdrawn && $i === $currentStepIdx;
    $bg      = $isWithdrawn ? '#FCA5A5' : ($current ? '#1d4ed8' : ($done ? '#059669' : '#e5e7eb'));
    $fg      = ($current || $done || $isWithdrawn) ? '#fff' : '#6b7280';

    echo '<div style="display:flex;flex-direction:column;align-items:center;flex:1;min-width:80px">';
    echo '<div style="width:32px;height:32px;border-radius:50%;background:' . $bg . ';display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:600;color:' . $fg . '">'
       . ($done ? '&#10003;' : ($i + 1))
       . '</div>';
    echo '<div style="font-size:11px;text-align:center;margin-top:6px;color:' . ($current ? '#1d4ed8' : '#6b7280') . ';font-weight:' . ($current ? '600' : '400') . '">'
       . htmlspecialchars($step['label']) . '</div>';
    echo '</div>';

    if ($i < count($journey) - 1) {
        $lineColour = (!$isWithdrawn && $i < $currentStepIdx) ? '#059669' : '#e5e7eb';
        echo '<div style="flex:0 0 20px;height:2px;background:' . $lineColour . ';margin-bottom:16px"></div>';
    }
}
echo '</div>';

// Status message
if ($isWithdrawn) {
    echo '<p style="font-size:13px;color:#DC2626;font-weight:500">' . htmlspecialchars($statusDesc) . '</p>';
} else {
    echo '<p style="font-size:13px;color:#6B7280">' . htmlspecialchars($statusDesc) . '</p>';
}
echo '</div>';

// --- Enquiry details ---
echo '<div style="margin-bottom:24px;padding:16px;background:#f9fafb;border-radius:8px;border:1px solid #e5e7eb">';
echo '<h4 style="font-weight:600;font-size:14px;margin-bottom:8px">' . __('Your enquiry details') . '</h4>';
echo '<table style="font-size:13px;width:100%">';
echo '<tr><td style="color:#6B7280;padding:4px 16px 4px 0;width:140px">' . __('Name') . '</td><td>' . htmlspecialchars(Format::name('', $lead['preferredName'], $lead['surname'], 'Student')) . '</td></tr>';
echo '<tr><td style="color:#6B7280;padding:4px 16px 4px 0">' . __('Email') . '</td><td>' . htmlspecialchars($lead['email']) . '</td></tr>';
if (!empty($lead['programmeInterest'])) {
    echo '<tr><td style="color:#6B7280;padding:4px 16px 4px 0">' . __('Programme') . '</td><td>' . htmlspecialchars($lead['programmeInterest']) . '</td></tr>';
}
if (!empty($lead['intakeYear'])) {
    echo '<tr><td style="color:#6B7280;padding:4px 16px 4px 0">' . __('Intake') . '</td><td>' . htmlspecialchars($lead['intakeYear']) . '</td></tr>';
}
echo '<tr><td style="color:#6B7280;padding:4px 16px 4px 0">' . __('Submitted') . '</td><td>' . Format::dateReadable($lead['timestampCreated']) . '</td></tr>';
echo '</table>';
echo '</div>';

// --- Public notes from admissions team ---
if (!empty($lead['publicNotes'])) {
    echo '<div style="margin-bottom:24px;padding:16px;background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px">';
    echo '<h4 style="font-weight:600;font-size:14px;color:#1E40AF;margin-bottom:4px">' . __('Message from the admissions team') . '</h4>';
    echo '<p style="font-size:13px;color:#1E40AF">' . nl2br(htmlspecialchars($lead['publicNotes'])) . '</p>';
    echo '</div>';
}

// --- Next action / eligibility check ---
$eligCheckURL = !empty($token)
    ? $session->get('absoluteURL') . '/modules/' . rawurlencode('Admissions Pipeline') . '/eligibility_check_public.php?token=' . urlencode($token)
    : '';

if ($hasEligibilityCriteria && !$isWithdrawn && $lead['status'] !== 'Applied') {
    if (empty($eligResult) && !empty($eligCheckURL)) {
        // Not yet assessed — prominent CTA
        echo '<div style="margin-bottom:24px;padding:20px;background:#FEF3C7;border:1px solid #FCD34D;border-radius:8px;text-align:center">';
        echo '<p style="font-size:15px;color:#92400E;font-weight:600;margin-bottom:8px">' . __('Next step: Check your eligibility') . '</p>';
        echo '<p style="font-size:13px;color:#92400E;margin-bottom:16px">' . __('Before you can apply, please complete a short eligibility check.') . '</p>';
        echo '<a href="' . htmlspecialchars($eligCheckURL) . '" style="display:inline-block;padding:10px 24px;background:#D97706;color:#fff;border-radius:6px;font-size:14px;font-weight:600;text-decoration:none">' . __('Check Eligibility') . '</a>';
        echo '</div>';
    } elseif ($eligResult === 'Eligible') {
        echo '<div style="margin-bottom:24px;padding:16px;background:#D1FAE5;border:1px solid #6EE7B7;border-radius:8px">';
        echo '<p style="font-size:13px;color:#065F46;font-weight:600">' . __('You are eligible for this programme. Our admissions team will be in touch with instructions to complete your formal application.') . '</p>';
        echo '</div>';
    } elseif (in_array($eligResult, ['Review Required', 'Pending'])) {
        echo '<div style="margin-bottom:24px;padding:16px;background:#FEF3C7;border:1px solid #FCD34D;border-radius:8px">';
        echo '<p style="font-size:13px;color:#92400E;font-weight:600">' . __('Your eligibility assessment has been submitted and is being reviewed. We will be in touch with the outcome.') . '</p>';
        echo '</div>';
    } elseif ($eligResult === 'Ineligible') {
        echo '<div style="margin-bottom:24px;padding:16px;background:#FEE2E2;border:1px solid #FCA5A5;border-radius:8px">';
        echo '<p style="font-size:13px;color:#991B1B;font-weight:600">' . __('Based on your responses, you do not currently meet the eligibility criteria for this programme. Please contact the admissions office if you have questions.') . '</p>';
        echo '</div>';
    }
}

// --- Converted to application — show link to complete it ---
if (!empty($lead['gibbonAdmissionsApplicationID'])) {
    // Look up the admissions account to build the access link
    $admissionsApp = $pdo->selectOne(
        "SELECT foreignTableID FROM gibbonAdmissionsApplication WHERE gibbonAdmissionsApplicationID = :id",
        ['id' => $lead['gibbonAdmissionsApplicationID']]
    );
    $admAccountID = is_array($admissionsApp) ? ($admissionsApp['foreignTableID'] ?? '') : ($admissionsApp ?: '');

    $admAccount = [];
    if (!empty($admAccountID)) {
        $admAccount = $pdo->selectOne(
            "SELECT accessID, accessToken, timestampTokenExpire FROM gibbonAdmissionsAccount WHERE gibbonAdmissionsAccountID = :id",
            ['id' => $admAccountID]
        );
        if (!is_array($admAccount)) $admAccount = [];
    }

    $hasValidToken = !empty($admAccount['accessToken'])
        && !empty($admAccount['timestampTokenExpire'])
        && strtotime($admAccount['timestampTokenExpire']) > time();

    echo '<div style="margin-bottom:24px;padding:20px;background:#F0FDF4;border:1px solid #BBF7D0;border-radius:8px">';

    if ($hasValidToken) {
        $appFormURL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions/applicationFormView.php&acc='
            . urlencode($admAccount['accessID']) . '&tok=' . urlencode($admAccount['accessToken']);

        echo '<p style="font-size:15px;color:#166534;font-weight:600;margin-bottom:8px">' . __('Next step: Complete your application') . '</p>';
        echo '<p style="font-size:13px;color:#166534;margin-bottom:16px">' . __('Please click the button below to access and complete your formal application form.') . '</p>';
        echo '<a href="' . htmlspecialchars($appFormURL) . '" style="display:inline-block;padding:10px 24px;background:#059669;color:#fff;border-radius:6px;font-size:14px;font-weight:600;text-decoration:none">' . __('Complete Application') . '</a>';
        echo '<p style="font-size:11px;color:#6B7280;margin-top:8px">' . __('Link expires: ') . date('j M Y', strtotime($admAccount['timestampTokenExpire'])) . '</p>';
    } else {
        echo '<p style="font-size:13px;color:#166534;font-weight:600;margin-bottom:8px">' . __('Your application has been created.') . '</p>';
        echo '<p style="font-size:13px;color:#166534">' . __('Please check your email for a link to complete your application form. If the link has expired, visit the admissions page and enter your email to receive a new one.') . '</p>';
    }

    echo '</div>';
}

// --- Contact footer ---
echo '<p style="font-size:11px;color:#9CA3AF;margin-top:32px">' . __('If you have any questions, please contact the admissions office directly.') . '</p>';

// --- Document upload section ---
$tokenAccessEnabled = $settingGateway->getSettingByScope('Admissions Pipeline', 'applicantTokenAccess') === 'Y';
$uploadToken = $token ?? '';

if ($tokenAccessEnabled && !empty($lead['admissionsPipelineLeadID'])) {
    $templateGateway = $container->get(DocumentTemplateGateway::class);
    $docGateway      = $container->get(DocumentGateway::class);

    $templates = $templateGateway->getTemplatesForLead($lead);
    $checklist = $docGateway->getChecklistForLead((int)$lead['admissionsPipelineLeadID'], $templates);

    if (!empty($checklist)) {
        $checklistIntro = $settingGateway->getSettingByScope('Admissions Pipeline', 'documentChecklistIntro')
            ?: 'Please upload the required documents listed below.';

        echo '<hr style="margin:24px 0;border:none;border-top:1px solid #e5e7eb">';
        echo '<h3 style="font-size:15px;font-weight:600;margin-bottom:8px">' . __('Required documents') . '</h3>';
        echo '<p style="font-size:13px;color:#6B7280;margin-bottom:16px">' . htmlspecialchars($checklistIntro) . '</p>';

        foreach ($checklist as $item) {
            $docID      = $item['admissionsPipelineDocumentID'];
            $templateID = $item['admissionsPipelineDocumentTemplateID'];
            $hasFile    = !empty($item['filename']);
            $status     = $item['status'];

            echo '<div style="margin-bottom:16px;padding:14px 16px;border:1px solid #e5e7eb;border-radius:8px;background:#fff">';

            // Header row: name + status badge
            echo '<div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:8px;margin-bottom:6px">';
            echo '<div>';
            echo '<strong style="font-size:14px">' . htmlspecialchars($item['templateName']) . '</strong>';
            if ($item['isRequired'] === 'Y') {
                echo ' <span style="font-size:11px;color:#DC2626;font-weight:500">Required</span>';
            } else {
                echo ' <span style="font-size:11px;color:#9CA3AF">Optional</span>';
            }
            echo '</div>';
            echo DocumentHelper::statusBadge($status);
            echo '</div>';

            // Instructions
            if (!empty($item['templateDescription'])) {
                echo '<p style="font-size:12px;color:#6B7280;margin-bottom:8px">' . htmlspecialchars($item['templateDescription']) . '</p>';
            }

            // Accepted types + size
            echo '<p style="font-size:11px;color:#9CA3AF;margin-bottom:8px">Accepted: '
               . htmlspecialchars($item['acceptedFileTypes'])
               . ' &bull; Max ' . $item['maxFileSizeMB'] . ' MB</p>';

            // Rejection reason (shown to applicant)
            if ($status === 'Rejected' && !empty($item['rejectionReason'])) {
                echo '<div style="padding:8px 10px;background:#FEF2F2;border:1px solid #FCA5A5;border-radius:6px;font-size:12px;color:#991B1B;margin-bottom:10px">';
                echo '<strong>Reason for rejection:</strong> ' . htmlspecialchars($item['rejectionReason']);
                echo '</div>';
            }

            // Existing file
            if ($hasFile && in_array($status, ['Uploaded','Received','Verified'])) {
                echo '<div style="font-size:12px;color:#374151;margin-bottom:8px">';
                if (!empty($uploadToken)) {
                    echo 'Uploaded: <a href="' . $session->get('absoluteURL')
                       . '/modules/Admissions Pipeline/docs_lead_download.php?admissionsPipelineDocumentID=' . $docID
                       . '&token=' . urlencode($uploadToken)
                       . '" style="color:#2563EB">'
                       . htmlspecialchars($item['originalFilename'] ?? $item['filename']) . '</a>';
                } else {
                    echo 'File submitted: ' . htmlspecialchars($item['originalFilename'] ?? $item['filename']);
                }
                echo '</div>';
            }

            // Upload form (show if Not Submitted or Rejected; allow re-upload if Uploaded)
            $canUpload = in_array($status, ['Not Submitted', 'Rejected', 'Uploaded']);
            if ($canUpload) {
                echo '<form method="POST" action="' . $session->get('absoluteURL') . '/modules/' . rawurlencode('Admissions Pipeline') . '/docs_applicant_upload.php" enctype="multipart/form-data" style="margin-top:8px">';
                echo '<input type="hidden" name="admissionsPipelineLeadID" value="' . $lead['admissionsPipelineLeadID'] . '">';
                echo '<input type="hidden" name="admissionsPipelineDocumentTemplateID" value="' . $templateID . '">';
                echo '<input type="hidden" name="token" value="' . htmlspecialchars($uploadToken) . '">';
                echo '<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">';
                echo '<input type="file" name="docfile" required '
                   . 'accept="' . DocumentHelper::acceptAttribute($item['acceptedFileTypes']) . '" '
                   . 'style="font-size:12px;flex:1;min-width:0">';
                echo '<button type="submit" style="padding:6px 14px;background:#1D4ED8;color:#fff;border:none;border-radius:6px;font-size:13px;cursor:pointer;white-space:nowrap">'
                   . ($status === 'Not Submitted' ? 'Upload' : 'Re-upload') . '</button>';
                echo '</div>';
                echo '</form>';
            }

            echo '</div>'; // end checklist item
        }
    }
}

if ($standalone) {
    echo '</body></html>';
}
