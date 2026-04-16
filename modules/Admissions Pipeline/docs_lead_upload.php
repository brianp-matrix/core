<?php
/*
Admissions Pipeline — docs_lead_upload.php
Staff: upload a document against a lead+template.
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentTemplateGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;
use Gibbon\Module\AdmissionsPipeline\DocumentHelper;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_lead.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$leadID     = intval($_GET['admissionsPipelineLeadID'] ?? 0);
$templateID = intval($_GET['admissionsPipelineDocumentTemplateID'] ?? 0);

if (!$leadID || !$templateID) { $page->addError(__('Missing parameters.')); return; }

$lead = $container->get(LeadGateway::class)->getLeadByID($leadID);
$tpl  = $container->get(DocumentTemplateGateway::class)->getByID($templateID);

if (empty($lead) || empty($tpl)) { $page->addError(__('Record not found.')); return; }

$page->breadcrumbs
    ->add(__('Manage Leads'), 'leads_manage.php')
    ->add(Format::name('', $lead['preferredName'], $lead['surname'], 'Student'), 'leads_manage_view.php?admissionsPipelineLeadID=' . $leadID)
    ->add(__('Documents'), 'docs_lead.php?admissionsPipelineLeadID=' . $leadID)
    ->add(__('Upload'));

$existing = $container->get(DocumentGateway::class)->getDocumentByLeadAndTemplate($leadID, $templateID);

if ($existing) {
    $page->addMessage(__('A file is already uploaded for this document. Uploading a new file will replace it.'));
}

$form = Form::create('uploadDoc', $session->get('absoluteURL') . '/modules/Admissions Pipeline/docs_lead_uploadProcess.php');
$form->setEncType('multipart/form-data');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('admissionsPipelineLeadID', $leadID);
$form->addHiddenValue('admissionsPipelineDocumentTemplateID', $templateID);

$form->addRow()->addHeading(htmlspecialchars($tpl['name']));

if (!empty($tpl['description'])) {
    $row = $form->addRow();
        $row->addContent('<p style="font-size:13px;color:#6B7280">' . htmlspecialchars($tpl['description']) . '</p>');
}

$row = $form->addRow();
    $row->addLabel('docfile', __('File'))
        ->description(__('Accepted types: ') . $tpl['acceptedFileTypes'] . __(' — Max size: ') . $tpl['maxFileSizeMB'] . ' MB');
    $row->addFileUpload('docfile')
        ->required()
        ->accepts(DocumentHelper::acceptAttribute($tpl['acceptedFileTypes']));

$row = $form->addRow();
    $row->addLabel('staffNotes', __('Internal notes (optional)'));
    $row->addTextField('staffNotes')->maxLength(255);

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit(__('Upload document'));

echo $form->getOutput();
