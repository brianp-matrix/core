<?php
/*
Admissions Pipeline — docs_upload.php
Staff (and shared logic used by applicant upload) — upload a file for a document slot.
*/

use Gibbon\Forms\Form;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_manage.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$docID  = intval($_GET['admissionsPipelineDocumentID'] ?? 0);
$leadID = intval($_GET['admissionsPipelineLeadID'] ?? 0);

$documentGateway = $container->get(DocumentGateway::class);
$doc             = $documentGateway->getDocumentByID($docID);

if (empty($doc)) { $page->addError(__('Document record not found.')); return; }

$page->breadcrumbs
    ->add(__('Manage Leads'), 'leads_manage.php')
    ->add(__('Documents'), 'docs_manage.php?admissionsPipelineLeadID=' . $leadID)
    ->add(__('Upload: ') . htmlspecialchars($doc['typeName']));

$form = Form::create('uploadDoc',
    $session->get('absoluteURL') . '/modules/Admissions Pipeline/docs_uploadProcess.php',
    'post', 'multipart/form-data');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('admissionsPipelineDocumentID', $docID);
$form->addHiddenValue('admissionsPipelineLeadID', $leadID);

$form->addRow()->addHeading(htmlspecialchars($doc['typeName']));

$accepted  = implode(', .', array_map('trim', explode(',', $doc['acceptedFileTypes'])));
$maxSizeMB = $doc['maxFileSizeMB'] ?? 5;

$row = $form->addRow();
    $row->addLabel('file', __('Select file'))
        ->description(__('Accepted types: ') . htmlspecialchars($doc['acceptedFileTypes'])
            . '. ' . __('Max size: ') . $maxSizeMB . ' MB.');
    $row->addFileUpload('file')
        ->accepts('.' . $accepted)
        ->required();

$row = $form->addRow();
    $row->addLabel('staffNotes', __('Notes (internal)'));
    $row->addTextArea('staffNotes')->setRows(2)->maxLength(500);

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit(__('Upload document'));

echo $form->getOutput();
