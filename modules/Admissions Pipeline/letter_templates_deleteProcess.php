<?php
/*
Admissions Pipeline — letter_templates_deleteProcess.php
*/

use Gibbon\Module\AdmissionsPipeline\Domain\LetterTemplateGateway;

require __DIR__ . '/../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/letter_templates.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/letter_templates.php')) {
    header("Location: $URL&return=error0"); exit;
}

$id = intval($_POST['admissionsPipelineLetterTemplateID'] ?? 0);
if (!$id) {
    header("Location: $URL&return=error1"); exit;
}

$container->get(LetterTemplateGateway::class)->delete($id);

header("Location: $URL&return=success0"); exit;
