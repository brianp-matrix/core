<?php
/*
Admissions Pipeline — docs_templates_addProcess.php
*/

use Gibbon\Data\Validator;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentTemplateGateway;

require __DIR__ . '/../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/docs_templates_add.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_templates.php')) {
    header("Location: $URL&return=error0"); exit;
}

$validator = $container->get(Validator::class);
$post = $validator->sanitize($_POST, [
    'name'                    => 'string',
    'description'             => 'string',
    'isRequired'              => 'string',
    'acceptedFileTypes'       => 'string',
    'maxFileSizeMB'           => 'integer',
    'scope'                   => 'string',
    'scopeValueProgramme'     => 'string',
    'scopeValueProgrammeCustom' => 'string',
    'scopeValueFormGroup'     => 'string',
    'sortOrder'               => 'integer',
    'active'                  => 'string',
]);

if (empty($post['name'])) {
    header("Location: $URL&return=error1"); exit;
}

// Resolve scopeValue
$scope = $post['scope'] ?? 'Global';
$scopeValue = null;
if ($scope === 'Programme') {
    $scopeValue = !empty($post['scopeValueProgrammeCustom'])
        ? $post['scopeValueProgrammeCustom']
        : ($post['scopeValueProgramme'] ?: null);
} elseif ($scope === 'FormGroup') {
    $scopeValue = $post['scopeValueFormGroup'] ?: null;
}

$gateway = $container->get(DocumentTemplateGateway::class);
$id = $gateway->insert([
    'name'              => $post['name'],
    'description'       => $post['description'],
    'isRequired'        => $post['isRequired'] ?? 'Y',
    'acceptedFileTypes' => $post['acceptedFileTypes'] ?: 'pdf,jpg,jpeg,png,doc,docx',
    'maxFileSizeMB'     => max(1, (int)($post['maxFileSizeMB'] ?? 5)),
    'scope'             => $scope,
    'scopeValue'        => $scopeValue,
    'sortOrder'         => (int)($post['sortOrder'] ?? 0),
    'active'            => $post['active'] ?? 'Y',
    'gibbonPersonIDCreated' => $session->get('gibbonPersonID'),
    'timestampCreated'  => date('Y-m-d H:i:s'),
]);

if (!$id) {
    header("Location: $URL&return=error2"); exit;
}

header("Location: " . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/docs_templates.php&return=success0');
exit;
