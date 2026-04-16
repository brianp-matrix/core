<?php
/*
Admissions Pipeline — leads_enquiry_triageProcess.php
*/

use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\ActivityGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\WebEnquiryGateway;

require __DIR__ . '/../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_enquiries.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_manage.php')) {
    header("Location: $URL&return=error0"); exit;
}

$enquiryGateway  = $container->get(WebEnquiryGateway::class);
$leadGateway     = $container->get(LeadGateway::class);
$activityGateway = $container->get(ActivityGateway::class);

$eid    = intval($_REQUEST['admissionsPipelineWebEnquiryID'] ?? 0);
$action = $_REQUEST['action'] ?? '';

$enquiry = $enquiryGateway->getByID($eid);
if (empty($enquiry)) {
    header("Location: $URL&return=error1"); exit;
}

if ($action === 'spam') {
    $enquiryGateway->update($eid, ['status' => 'Spam']);
    header("Location: $URL&return=success0"); exit;
}

if ($action === 'accept') {
    $ownerID = intval($_POST['gibbonPersonIDOwner'] ?? 0);

    $leadID = $leadGateway->insert([
        'gibbonSchoolYearID'    => $session->get('gibbonSchoolYearID'),
        'gibbonPersonIDOwner'   => $ownerID ?: null,
        'gibbonPersonIDCreated' => $session->get('gibbonPersonID'),
        'status'                => 'New',
        'source'                => 'Web Enquiry',
        'surname'               => $enquiry['surname'],
        'firstName'             => $enquiry['preferredName'],
        'preferredName'         => $enquiry['preferredName'],
        'email'                 => $enquiry['email'],
        'phone'                 => $enquiry['phone'],
        'programmeInterest'     => $enquiry['programme'],
        'notes'                 => $enquiry['message'],
        'timestampCreated'      => date('Y-m-d H:i:s'),
    ]);

    if (!$leadID) {
        header("Location: $URL&return=error2"); exit;
    }

    $enquiryGateway->linkToLead($eid, $leadID);

    $activityGateway->logActivity(
        $leadID,
        $session->get('gibbonPersonID'),
        'Note',
        'Lead created from web enquiry (enquiry ID: ' . $eid . ').',
        null,
        'New'
    );

    $redirectURL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_manage_view.php&admissionsPipelineLeadID=' . $leadID . '&return=success0';
    header("Location: $redirectURL"); exit;
}

header("Location: $URL&return=error0");
exit;
