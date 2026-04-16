<?php
/*
Admissions Pipeline — board_criteria_addProcess.php
Inserts a new scoring criteria record.
*/

use Gibbon\Module\AdmissionsPipeline\Domain\ScoringGateway;

require __DIR__ . '/../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/board_criteria.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/board_criteria.php')) {
    header("Location: {$URL}&return=error0");
    exit;
}

$name        = trim($_POST['name'] ?? '');
$description = trim($_POST['description'] ?? '');
$maxScore    = intval($_POST['maxScore'] ?? 10);
$weight      = floatval($_POST['weight'] ?? 1.00);
$programme   = trim($_POST['programme'] ?? '');
$sortOrder   = intval($_POST['sortOrder'] ?? 0);
$active      = $_POST['active'] ?? 'Y';

if (empty($name) || $maxScore < 1) {
    header("Location: {$URL}&return=error1");
    exit;
}

$gateway  = $container->get(ScoringGateway::class);
$inserted = $gateway->insert([
    'name'                  => $name,
    'description'           => $description ?: null,
    'maxScore'              => $maxScore,
    'weight'                => number_format($weight, 2, '.', ''),
    'programme'             => $programme ?: null,
    'sortOrder'             => $sortOrder,
    'active'                => $active,
    'gibbonPersonIDCreated' => $session->get('gibbonPersonID'),
]);

header("Location: {$URL}&return=" . ($inserted ? 'success0' : 'error2'));
exit;
