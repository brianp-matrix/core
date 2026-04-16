<?php
/*
Admissions Pipeline — docs_review.php
Staff: review an uploaded document — mark as Received, Verified or Rejected.
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_manage.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$docID  = intval($_GET['admissionsPipelineDocumentID'] ?? 0);
$leadID = intval($_GET['admissionsPipelineLeadID'] ?? 0);

$documentGateway = $container->get(DocumentGateway::class);
$doc             = $documentGateway->getDocumentByID($docID);

if (empty($doc)) { $page->addError(__('Document not found.')); return; }

$page->breadcrumbs
    ->add(__('Manage Leads'), 'leads_manage.php')
    ->add(__('Documents'), 'docs_manage.php?admissionsPipelineLeadID=' . $leadID)
    ->add(__('Review: ') . htmlspecialchars($doc['typeName']));

// Show the current file for reference
if (!empty($doc['filename'])) {
    $downloadURL = $session->get('absoluteURL') . '/modules/Admissions Pipeline/docs_download.php?admissionsPipelineDocumentID=' . $docID;
    $page->addMessage(
        __('Current file: ') . '<a href="' . $downloadURL . '" target="_blank" class="underline">'
        . htmlspecialchars($doc['originalFilename'] ?? $doc['filename']) . '</a>'
    );
}

$form = Form::create('reviewDoc', $session->get('absoluteURL') . '/modules/Admissions Pipeline/docs_reviewProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('admissionsPipelineDocumentID', $docID);
$form->addHiddenValue('admissionsPipelineLeadID', $leadID);

$form->addRow()->addHeading(__('Review decision'));

$row = $form->addRow();
    $row->addLabel('status', __('Decision'));
    $row->addSelect('status')->fromArray([
        'Received' => __('Received — logged, awaiting full verification'),
        'Verified' => __('Verified — accepted'),
        'Rejected' => __('Rejected — return to applicant'),
    ])->required()->selected($doc['status'] !== 'Not Submitted' ? $doc['status'] : 'Received');

$row = $form->addRow();
    $row->addLabel('rejectionReason', __('Rejection reason'))
        ->description(__('Required if rejecting. Shown to the applicant.'));
    $row->addTextArea('rejectionReason')->setRows(3)->setValue($doc['rejectionReason'] ?? '');

$row = $form->addRow();
    $row->addLabel('staffNotes', __('Internal notes'))
        ->description(__('Not shown to the applicant.'));
    $row->addTextArea('staffNotes')->setRows(2)->setValue($doc['staffNotes'] ?? '');

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit(__('Save decision'));

echo $form->getOutput();
