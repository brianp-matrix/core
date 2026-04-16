<?php
/*
Admissions Pipeline — ratification_settings_addProcess.php
Inserts a new ratification criteria record.
*/

use Gibbon\Module\AdmissionsPipeline\Domain\RatificationConfigGateway;

require __DIR__ . '/../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/ratification_settings.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/ratification_settings.php')) {
    header("Location: $URL&return=error0");
    exit;
}

$name        = trim($_POST['name'] ?? '');
$description = trim($_POST['description'] ?? '');
$programme   = trim($_POST['programme'] ?? '');
$isRequired  = $_POST['isRequired'] ?? 'Y';
$sortOrder   = intval($_POST['sortOrder'] ?? 0);
$active      = $_POST['active'] ?? 'Y';

if (empty($name)) {
    header("Location: $URL&return=error1");
    exit;
}

$gateway = $container->get(RatificationConfigGateway::class);
$inserted = $gateway->insert([
    'name'                  => $name,
    'description'           => $description,
    'programme'             => $programme,
    'isRequired'            => $isRequired,
    'sortOrder'             => $sortOrder,
    'active'                => $active,
    'gibbonPersonIDCreated' => $session->get('gibbonPersonID'),
    'timestampCreated'      => date('Y-m-d H:i:s'),
]);

header("Location: $URL&return=" . ($inserted ? 'success0' : 'error2'));
exit;
