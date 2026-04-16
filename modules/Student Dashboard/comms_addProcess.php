<?php
/*
Student Dashboard module — comms_addProcess.php
Logs a communication entry for a student.
*/

use Gibbon\Module\StudentDashboard\Domain\CommunicationGateway;

require_once '../../gibbon.php';

$gibbonPersonID = $_POST['gibbonPersonID'] ?? '';
$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Student Dashboard/comms_log.php&gibbonPersonID=' . $gibbonPersonID;

if (!isActionAccessible($guid, $connection2, '/modules/Student Dashboard/comms_log.php')) {
    header("Location: {$URL}&return=error0");
    exit;
}

if (empty($gibbonPersonID)) {
    header("Location: {$URL}&return=error1");
    exit;
}

$direction      = $_POST['direction'] ?? 'Outbound';
$channel        = $_POST['channel'] ?? 'Email';
$subject        = trim($_POST['subject'] ?? '');
$body           = trim($_POST['body'] ?? '');
$recipientEmail = trim($_POST['recipientEmail'] ?? '');

if (empty($subject)) {
    header("Location: {$URL}&return=error1");
    exit;
}

$commsGateway = $container->get(CommunicationGateway::class);

$inserted = $commsGateway->insert([
    'gibbonPersonID'       => $gibbonPersonID,
    'gibbonPersonIDSender' => $session->get('gibbonPersonID'),
    'direction'            => $direction,
    'channel'              => $channel,
    'subject'              => $subject,
    'body'                 => $body,
    'recipientEmail'       => $recipientEmail ?: null,
]);

if ($inserted) {
    header("Location: {$URL}&return=success0");
} else {
    header("Location: {$URL}&return=error5");
}
exit;
