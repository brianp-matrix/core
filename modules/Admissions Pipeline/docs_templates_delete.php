<?php
// docs_templates_delete.php
use Gibbon\Forms\Prefab\DeleteForm;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentTemplateGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_templates.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$id  = intval($_GET['admissionsPipelineDocumentTemplateID'] ?? 0);
$tpl = $container->get(DocumentTemplateGateway::class)->getByID($id);

if (empty($tpl)) { $page->addError(__('Template not found.')); return; }

// Warn if documents already uploaded against this template
$docCount = $pdo->selectOne(
    "SELECT COUNT(*) AS total FROM admissionsPipelineDocument WHERE admissionsPipelineDocumentTemplateID = :id",
    ['id' => $id]
)['total'] ?? 0;

if ($docCount > 0) {
    $page->addWarning(sprintf(
        __('This template has %d uploaded document(s) against it. Deleting the template will not delete the files, but they will no longer appear in any checklist.'),
        $docCount
    ));
}

$form = DeleteForm::createForm($session->get('absoluteURL') . '/modules/Admissions Pipeline/docs_templates_deleteProcess.php');
$form->addHiddenValue('admissionsPipelineDocumentTemplateID', $id);
echo $form->getOutput();
