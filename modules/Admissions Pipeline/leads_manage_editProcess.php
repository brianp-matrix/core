<?php
/*
Admissions Pipeline — leads_manage_editProcess.php
*/

use Gibbon\Data\Validator;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;

require __DIR__ . '/../../gibbon.php';

$leadID = intval($_POST['admissionsPipelineLeadID'] ?? 0);
$URL    = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_manage_edit.php&admissionsPipelineLeadID=' . $leadID;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_manage.php') || !$leadID) {
    header("Location: $URL&return=error0"); exit;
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
    'source'              => 'string',
    'gibbonPersonIDOwner' => 'integer',
    'notes'               => 'string',
    'publicNotes'         => 'string',
]);

if (empty($post['surname']) || empty($post['preferredName'])) {
    header("Location: $URL&return=error1"); exit;
}

$leadGateway     = $container->get(LeadGateway::class);
$activityGateway = $container->get(ActivityGateway::class);

$updated = $leadGateway->update($leadID, [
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
    'source'                => $post['source'],
    'gibbonPersonIDOwner'   => !empty($post['gibbonPersonIDOwner']) ? $post['gibbonPersonIDOwner'] : null,
    'notes'                 => $post['notes'],
    'publicNotes'           => $post['publicNotes'],
    'timestampModified'     => date('Y-m-d H:i:s'),
]);

if (!$updated) {
    header("Location: $URL&return=error2"); exit;
}

$activityGateway->logActivity($leadID, $session->get('gibbonPersonID'), 'Note', 'Lead details updated.');

$redirectURL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_manage_view.php&admissionsPipelineLeadID=' . $leadID . '&return=success0';
header("Location: $redirectURL");
exit;
