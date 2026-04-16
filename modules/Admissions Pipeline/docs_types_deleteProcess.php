<?php
/*
Admissions Pipeline — docs_types_deleteProcess.php
*/
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;
require __DIR__ . '/../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/docs_types.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_types.php')) {
    header("Location: $URL&return=error0"); exit;
}

$typeID          = intval($_POST['admissionsPipelineDocumentTypeID'] ?? 0);
$documentGateway = $container->get(DocumentGateway::class);

$usageCount = $pdo->selectOne(
    "SELECT COUNT(*) AS total FROM admissionsPipelineDocument WHERE admissionsPipelineDocumentTypeID = :id",
    ['id' => $typeID]
)['total'] ?? 0;

if ($usageCount > 0) { header("Location: $URL&return=error3"); exit; }

$documentGateway->deleteDocumentType($typeID);
header("Location: $URL&return=success0");
exit;
