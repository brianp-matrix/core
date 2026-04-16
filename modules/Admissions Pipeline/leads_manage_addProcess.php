<?php
/*
Admissions Pipeline — leads_manage_addProcess.php
*/

use Gibbon\Data\Validator;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;

require __DIR__ . '/../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_manage_add.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_manage_add.php')) {
    $URL .= '&return=error0';
    header("Location: $URL");
    exit;
}

$validator = $container->get(Validator::class);
$post = $validator->sanitize($_POST, [
    'surname'             => 'string',
    'firstName'           => 'string',
    'preferredName'       => 'string',
    'email'               => 'email',
    'phone'               => 'string',
    'dateOfBirth'         => 'date',
    'nationality'         => 'string',
    'countryOfResidence'  => 'string',
    'programmeInterest'   => 'string',
    'intakeYear'          => 'string',
    'status'              => 'string',
    'source'              => 'string',
    'gibbonPersonIDOwner' => 'integer',
    'notes'               => 'string',
    'publicNotes'         => 'string',
    'gibbonSchoolYearID'  => 'integer',
]);

// Required fields check
if (empty($post['surname']) || empty($post['preferredName'])) {
    $URL .= '&return=error1';
    header("Location: $URL");
    exit;
}

$leadGateway     = $container->get(LeadGateway::class);
$activityGateway = $container->get(ActivityGateway::class);

$leadID = $leadGateway->insert([
    'gibbonSchoolYearID'    => $post['gibbonSchoolYearID'],
    'gibbonPersonIDOwner'   => !empty($post['gibbonPersonIDOwner']) ? $post['gibbonPersonIDOwner'] : null,
    'gibbonPersonIDCreated' => $session->get('gibbonPersonID'),
    'status'                => $post['status'] ?: 'New',
    'source'                => $post['source'] ?: 'Manual Entry',
    'surname'               => $post['surname'],
    'firstName'             => $post['firstName'],
    'preferredName'         => $post['preferredName'],
    'email'                 => $post['email'],
    'phone'                 => $post['phone'],
    'dateOfBirth'           => $post['dateOfBirth'] ?: null,
    'nationality'           => $post['nationality'],
    'countryOfResidence'    => $post['countryOfResidence'],
    'programmeInterest'     => $post['programmeInterest'],
    'intakeYear'            => $post['intakeYear'],
    'notes'                 => $post['notes'],
    'publicNotes'           => $post['publicNotes'],
    'timestampCreated'      => date('Y-m-d H:i:s'),
]);

if (!$leadID) {
    $URL .= '&return=error2';
    header("Location: $URL");
    exit;
}

// Log the creation
$activityGateway->logActivity(
    $leadID,
    $session->get('gibbonPersonID'),
    'Note',
    'Lead created manually by ' . $session->get('preferredName') . ' ' . $session->get('surname') . '.',
    null,
    $post['status'] ?: 'New'
);

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_manage_view.php&admissionsPipelineLeadID=' . $leadID . '&return=success0';
header("Location: $URL");
exit;
