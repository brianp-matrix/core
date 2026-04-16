<?php
/*
Admissions Pipeline — docs_types_delete.php
*/
use Gibbon\Forms\Prefab\DeleteForm;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_types.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$typeID          = $_GET['admissionsPipelineDocumentTypeID'] ?? '';
$documentGateway = $container->get(DocumentGateway::class);
$type            = $documentGateway->getDocumentTypeByID($typeID);

if (empty($type)) { $page->addError(__('Document type not found.')); return; }

// Block if any documents exist for this type
$usageCount = $pdo->selectOne(
    "SELECT COUNT(*) AS total FROM admissionsPipelineDocument WHERE admissionsPipelineDocumentTypeID = :id",
    ['id' => $typeID]
)['total'] ?? 0;

if ($usageCount > 0) {
    $page->addError(sprintf(
        __('This document type cannot be deleted because it is referenced by %d document record(s). Set it to Inactive instead.'),
        $usageCount
    ));
    return;
}

$form = DeleteForm::createForm(
    $session->get('absoluteURL') . '/modules/Admissions Pipeline/docs_types_deleteProcess.php'
);
$form->addHiddenValue('admissionsPipelineDocumentTypeID', $typeID);
echo $form->getOutput();
