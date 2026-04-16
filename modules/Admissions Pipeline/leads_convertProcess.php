<?php
/*
Admissions Pipeline — leads_convertProcess.php
Creates a Gibbon Admissions application from a pipeline lead.
*/

use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\EligibilityCriteriaGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\EligibilitySubmissionGateway;

require __DIR__ . '/../../gibbon.php';

$leadID = intval($_POST['admissionsPipelineLeadID'] ?? 0);
$URL    = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_manage_view.php&admissionsPipelineLeadID=' . $leadID;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_convert.php') || !$leadID) {
    header("Location: $URL&return=error0"); exit;
}

$leadGateway     = $container->get(LeadGateway::class);
$activityGateway = $container->get(ActivityGateway::class);

$lead = $leadGateway->getLeadByID($leadID);
if (empty($lead)) {
    header("Location: $URL&return=error1"); exit;
}

$gibbonFormGroupID = intval($_POST['gibbonFormGroupID'] ?? 0);
$conversionNote    = trim($_POST['conversionNote'] ?? '');

// Eligibility gate: block conversion if active criteria exist and lead is not eligible
$eligibilityCriteriaGateway  = $container->get(EligibilityCriteriaGateway::class);
$eligibilitySubmissionGateway = $container->get(EligibilitySubmissionGateway::class);

$activeCriteriaCount = $eligibilityCriteriaGateway->getActiveCriteriaCount($lead['programmeInterest'] ?? '');
if ($activeCriteriaCount > 0) {
    $latestSubmission = $eligibilitySubmissionGateway->getLatestByLead($leadID);
    if (empty($latestSubmission) || $latestSubmission['result'] !== 'Eligible') {
        header("Location: $URL&return=error6"); exit;
    }
}

// Insert into gibbonAdmissionsApplication
// Student data is stored as JSON in the `data` column; use the lead's school year.
try {
    // Find a valid application form
    // selectOne returns the scalar value directly for single-column queries
    $gibbonFormID = $pdo->selectOne(
        "SELECT gibbonFormID FROM gibbonForm WHERE type = 'Application' AND active = 'Y' LIMIT 1"
    );

    // Build the JSON data payload with lead info
    $jsonData = json_encode([
        'surname'       => $lead['surname'],
        'firstName'     => $lead['firstName'] ?: $lead['preferredName'],
        'preferredName' => $lead['preferredName'],
        'email'         => $lead['email'],
        'dob'           => $lead['dateOfBirth'],
    ]);

    // Generate a unique identifier for this application
    $identifier = bin2hex(random_bytes(20));

    // Create an admissions account for this applicant
    $accessID = bin2hex(random_bytes(32));
    $accountID = $pdo->insert(
        "INSERT INTO gibbonAdmissionsAccount (email, accessID, timestampCreated) VALUES (:email, :accessID, NOW())
         ON DUPLICATE KEY UPDATE gibbonAdmissionsAccountID = LAST_INSERT_ID(gibbonAdmissionsAccountID)",
        ['email' => $lead['email'], 'accessID' => $accessID]
    );

    // If account already existed, get its ID
    if (empty($accountID)) {
        $existingAccount = $pdo->selectOne("SELECT gibbonAdmissionsAccountID FROM gibbonAdmissionsAccount WHERE email = :email", ['email' => $lead['email']]);
        $accountID = $existingAccount['gibbonAdmissionsAccountID'] ?? null;
    }

    $applicationData = [
        'gibbonFormID'       => $gibbonFormID,
        'gibbonSchoolYearID' => $lead['gibbonSchoolYearID'],
        'gibbonFormGroupID'  => $gibbonFormGroupID ?: null,
        'foreignTable'       => 'gibbonAdmissionsAccount',
        'foreignTableID'     => $accountID,
        'status'             => 'Incomplete',
        'priority'           => 0,
        'identifier'         => $identifier,
        'data'               => $jsonData,
        'timestampCreated'   => date('Y-m-d H:i:s'),
    ];

    $cols    = implode(', ', array_keys($applicationData));
    $holders = implode(', ', array_map(fn($k) => ':' . $k, array_keys($applicationData)));
    $applicationID = $pdo->insert(
        "INSERT INTO gibbonAdmissionsApplication ($cols) VALUES ($holders)",
        $applicationData
    );

    if (!$applicationID) {
        throw new \Exception('Insert returned no ID');
    }

} catch (\Exception $e) {
    // Log and fall back gracefully
    error_log('Admissions Pipeline convert error: ' . $e->getMessage());
    $applicationID = null;
}

// Update lead: set status to Applied, store applicationID
$leadGateway->update($leadID, [
    'status'                         => 'Applied',
    'gibbonAdmissionsApplicationID'  => $applicationID,
    'timestampModified'              => date('Y-m-d H:i:s'),
]);

$detail = 'Lead converted to formal Admissions application'
        . ($applicationID ? ' (ID: ' . $applicationID . ')' : ' (application creation failed — check schema)')
        . '.'
        . ($conversionNote ? ' ' . $conversionNote : '');

$activityGateway->logActivity($leadID, $session->get('gibbonPersonID'), 'Conversion', $detail, 'Applied', 'Applied');

// Transfer pipeline documents to the application
if ($applicationID && $gibbonFormID) {
    $pipelineDocs = $pdo->select(
        "SELECT doc.filename, doc.originalFilename, tpl.name AS templateName
         FROM admissionsPipelineDocument AS doc
         LEFT JOIN admissionsPipelineDocumentTemplate AS tpl
            ON tpl.admissionsPipelineDocumentTemplateID = doc.admissionsPipelineDocumentTemplateID
         WHERE doc.admissionsPipelineLeadID = :leadID
           AND doc.filename IS NOT NULL AND doc.filename != ''
           AND doc.status IN ('Uploaded', 'Received', 'Verified')",
        ['leadID' => $leadID]
    )->fetchAll();

    $absolutePath = $session->get('absolutePath');
    $uploadPath   = '/uploads/admissions/';

    // Ensure target directory exists
    if (!is_dir($absolutePath . $uploadPath)) {
        @mkdir($absolutePath . $uploadPath, 0755, true);
    }

    foreach ($pipelineDocs as $doc) {
        $sourcePath = $absolutePath . '/uploads/admissions-pipeline/' . $doc['filename'];
        $docName    = $doc['templateName'] ?: $doc['originalFilename'] ?: $doc['filename'];

        // Copy file to admissions uploads folder
        $newFilename = $identifier . '_' . basename($doc['filename']);
        $destPath    = $absolutePath . $uploadPath . $newFilename;

        if (file_exists($sourcePath)) {
            @copy($sourcePath, $destPath);
        }

        // Create gibbonFormUpload record
        $pdo->insert(
            "INSERT INTO gibbonFormUpload (gibbonFormID, foreignTable, foreignTableID, name, path, confirmed, timestamp)
             VALUES (:gibbonFormID, 'gibbonAdmissionsAccount', :foreignTableID, :name, :path, 'Y', NOW())",
            [
                'gibbonFormID'   => $gibbonFormID,
                'foreignTableID' => $accountID,
                'name'           => $docName,
                'path'           => $uploadPath . $newFilename,
            ]
        );
    }
}

// Generate access token and email the applicant a link to complete their application
if ($applicationID && !empty($accountID) && !empty($lead['email'])) {
    $absoluteURL = $session->get('absoluteURL') ?: '';

    // Get the account's accessID
    $account = $pdo->selectOne(
        "SELECT accessID FROM gibbonAdmissionsAccount WHERE gibbonAdmissionsAccountID = :id",
        ['id' => $accountID]
    );
    // selectOne returns scalar for single-column queries
    $accAccessID = is_array($account) ? ($account['accessID'] ?? '') : ($account ?: '');

    // Generate a fresh access token and set expiry
    $accessToken  = bin2hex(random_bytes(20));
    $accessExpiry = date('Y-m-d H:i:s', strtotime('+7 days'));

    $pdo->update(
        "UPDATE gibbonAdmissionsAccount SET accessToken = :token, timestampTokenExpire = :expiry, timestampActive = NOW()
         WHERE gibbonAdmissionsAccountID = :id",
        ['token' => $accessToken, 'expiry' => $accessExpiry, 'id' => $accountID]
    );

    // Build the application form link
    $applicationLink = $absoluteURL . '/index.php?q=/modules/Admissions/applicationFormView.php&acc='
        . urlencode($accAccessID) . '&tok=' . urlencode($accessToken);

    // Send email to applicant
    $orgEmail = $session->get('organisationEmail') ?: 'admissions@school.edu';
    $orgName  = $session->get('organisationName') ?: '';
    $preferredName = $lead['preferredName'] ?? '';

    $subject = 'Complete your application — ' . $orgName;
    $body    = "Dear {$preferredName},\n\n"
        . "Great news! You have been invited to complete your formal application.\n\n"
        . "Please click the link below to access and complete your application form:\n"
        . "{$applicationLink}\n\n"
        . "This link will expire on " . date('j M Y', strtotime($accessExpiry)) . ". "
        . "If it expires, you can request a new link from the admissions page.\n\n"
        . "Kind regards,\n"
        . "Admissions Team\n"
        . $orgName;

    @mail($lead['email'], $subject, $body, "From: {$orgEmail}");

    // Log the email
    $activityGateway->logActivity($leadID, $session->get('gibbonPersonID'), 'Email',
        'Application form link emailed to ' . $lead['email'] . '.');
}

// If application was created, redirect to it in the Admissions module
if ($applicationID) {
    $redirectURL = $session->get('absoluteURL')
        . '/index.php?q=/modules/Admissions/applications_manage_edit.php&gibbonAdmissionsApplicationID='
        . $applicationID . '&return=success0';
    header("Location: $redirectURL");
    exit;
}

header("Location: $URL&return=success0");
exit;
