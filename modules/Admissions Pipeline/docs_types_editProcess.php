<?php
/*
Admissions Pipeline — docs_types_editProcess.php
*/
use Gibbon\Data\Validator;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;
require __DIR__ . '/../../gibbon.php';

$typeID = intval($_POST['admissionsPipelineDocumentTypeID'] ?? 0);
$URL    = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/docs_types_edit.php&admissionsPipelineDocumentTypeID=' . $typeID;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_types.php') || !$typeID) {
    header("Location: $URL&return=error0"); exit;
}

$validator = $container->get(Validator::class);
$post = $validator->sanitize($_POST, [
    'name'                 => 'string',
    'description'          => 'string',
    'required'             => 'string',
    'allowApplicantUpload' => 'string',
    'acceptedFileTypes'    => 'string',
    'maxFileSizeMB'        => 'integer',
    'programmeFilter'      => 'string',
    'formGroupFilter'      => 'array',
    'sortOrder'            => 'integer',
    'active'               => 'string',
]);

if (empty($post['name'])) { header("Location: $URL&return=error1"); exit; }

$formGroupFilter = '';
if (!empty($post['formGroupFilter']) && is_array($post['formGroupFilter'])) {
    $formGroupFilter = implode(',', array_filter(array_map('intval', $post['formGroupFilter'])));
}

$documentGateway = $container->get(DocumentGateway::class);
$documentGateway->updateDocumentType($typeID, [
    'name'                 => $post['name'],
    'description'          => $post['description'],
    'required'             => $post['required'] === 'Y' ? 'Y' : 'N',
    'allowApplicantUpload' => $post['allowApplicantUpload'] === 'Y' ? 'Y' : 'N',
    'acceptedFileTypes'    => $post['acceptedFileTypes'] ?: 'pdf,jpg,jpeg,png,doc,docx',
    'maxFileSizeMB'        => max(1, (int)($post['maxFileSizeMB'] ?? 5)),
    'programmeFilter'      => trim($post['programmeFilter'] ?? ''),
    'formGroupFilter'      => $formGroupFilter,
    'sortOrder'            => (int)($post['sortOrder'] ?? 0),
    'active'               => $post['active'] === 'Y' ? 'Y' : 'N',
]);

header("Location: " . $session->get('absoluteURL') . "/index.php?q=/modules/Admissions Pipeline/docs_types.php&return=success0");
exit;
