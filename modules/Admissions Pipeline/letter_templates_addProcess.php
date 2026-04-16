<?php
/*
Admissions Pipeline — letter_templates_addProcess.php
*/

use Gibbon\Data\Validator;
use Gibbon\Module\AdmissionsPipeline\Domain\LetterTemplateGateway;

require __DIR__ . '/../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/letter_templates_add.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/letter_templates.php')) {
    header("Location: $URL&return=error0"); exit;
}

$validator = $container->get(Validator::class);
$post = $validator->sanitize($_POST, [
    'name'       => 'string',
    'type'       => 'string',
    'bodyHtml'   => 'HTML',
    'headerHtml' => 'HTML',
    'footerHtml' => 'HTML',
    'active'     => 'string',
]);

if (empty($post['name']) || empty($post['bodyHtml'])) {
    header("Location: $URL&return=error1"); exit;
}

$validTypes = ['Offer', 'Conditional Offer', 'Enrolment', 'Transcript', 'Custom'];
if (!in_array($post['type'] ?? '', $validTypes)) {
    $post['type'] = 'Custom';
}

$gateway = $container->get(LetterTemplateGateway::class);
$id = $gateway->insert([
    'name'                  => $post['name'],
    'type'                  => $post['type'],
    'bodyHtml'              => $post['bodyHtml'],
    'headerHtml'            => $post['headerHtml'] ?: null,
    'footerHtml'            => $post['footerHtml'] ?: null,
    'active'                => $post['active'] ?? 'Y',
    'gibbonPersonIDCreated' => $session->get('gibbonPersonID'),
    'timestampCreated'      => date('Y-m-d H:i:s'),
]);

if (!$id) {
    header("Location: $URL&return=error2"); exit;
}

header("Location: " . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/letter_templates.php&return=success0');
exit;
