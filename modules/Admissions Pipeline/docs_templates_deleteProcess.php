<?php
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentTemplateGateway;
require __DIR__ . '/../../gibbon.php';
$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/docs_templates.php';
if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_templates.php')) {
    header("Location: $URL&return=error0"); exit;
}
$id = intval($_POST['admissionsPipelineDocumentTemplateID'] ?? 0);
if (!$id) { header("Location: $URL&return=error1"); exit; }
$container->get(DocumentTemplateGateway::class)->delete($id);
header("Location: $URL&return=success0"); exit;
