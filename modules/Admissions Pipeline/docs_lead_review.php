<?php
/*
Admissions Pipeline — docs_lead_review.php
Staff: review a document — mark as Received, Verified, or Rejected.
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;
use Gibbon\Module\AdmissionsPipeline\DocumentHelper;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_lead.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$docID  = intval($_GET['admissionsPipelineDocumentID'] ?? 0);
$leadID = intval($_GET['admissionsPipelineLeadID']     ?? 0);

if (!$docID || !$leadID) { $page->addError(__('Missing parameters.')); return; }

$docGateway = $container->get(DocumentGateway::class);
$doc        = $docGateway->getByID($docID);

if (empty($doc)) { $page->addError(__('Document record not found.')); return; }

$lead = $container->get(LeadGateway::class)->getLeadByID($leadID);

$page->breadcrumbs
    ->add(__('Manage Leads'), 'leads_manage.php')
    ->add(Format::name('', $lead['preferredName'], $lead['surname'], 'Student'), 'leads_manage_view.php?admissionsPipelineLeadID=' . $leadID)
    ->add(__('Documents'), 'docs_lead.php?admissionsPipelineLeadID=' . $leadID)
    ->add(__('Review document'));

// Fetch template name for context
$tpl = $pdo->selectOne(
    "SELECT * FROM admissionsPipelineDocumentTemplate WHERE admissionsPipelineDocumentTemplateID = :id",
    ['id' => $doc['admissionsPipelineDocumentTemplateID']]
);

echo '<div style="margin-bottom:16px;padding:12px 16px;background:var(--color-background-secondary,#f9fafb);border:1px solid #e5e7eb;border-radius:8px">';
echo '<strong>' . htmlspecialchars($tpl['name'] ?? 'Document') . '</strong>';
echo '<div style="font-size:12px;color:#6B7280;margin-top:4px">';
echo 'Original file: <a href="' . $session->get('absoluteURL') . '/modules/Admissions Pipeline/docs_lead_download.php&admissionsPipelineDocumentID=' . $docID . '" style="color:#2563EB">'
   . htmlspecialchars($doc['originalFilename'] ?? $doc['filename']) . '</a>';
if ($doc['fileSizeKB']) echo ' &bull; ' . round($doc['fileSizeKB'] / 1024, 1) . ' MB';
echo '</div>';
echo '<div style="margin-top:6px">Current status: ' . DocumentHelper::statusBadge($doc['status']) . '</div>';
echo '</div>';

$form = Form::create('reviewDoc', $session->get('absoluteURL') . '/modules/Admissions Pipeline/docs_lead_reviewProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('admissionsPipelineDocumentID', $docID);
$form->addHiddenValue('admissionsPipelineLeadID', $leadID);

$form->addRow()->addHeading(__('Review decision'));

$row = $form->addRow();
    $row->addLabel('status', __('New status'));
    $row->addSelect('status')->fromArray([
        'Received' => __('Received — document received, pending full verification'),
        'Verified' => __('Verified — document accepted and verified'),
        'Rejected' => __('Rejected — document rejected, applicant must re-submit'),
    ])->required()->selected($doc['status'] !== 'Not Submitted' ? $doc['status'] : 'Received');

$row = $form->addRow();
    $row->addLabel('rejectionReason', __('Rejection reason'))
        ->description(__('Required when rejecting. Shown to the applicant.'));
    $row->addTextArea('rejectionReason')->setRows(2)->setValue($doc['rejectionReason']);

$row = $form->addRow();
    $row->addLabel('staffNotes', __('Internal notes'))
        ->description(__('Not shown to the applicant.'));
    $row->addTextArea('staffNotes')->setRows(2)->setValue($doc['staffNotes']);

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit(__('Save review'));

echo $form->getOutput();
?>
<script>
function toggleRejectionReason() {
    var status = document.querySelector('[name="status"]').value;
    var row = document.querySelector('[name="rejectionReason"]').closest('tr');
    if (row) row.style.display = status === 'Rejected' ? '' : 'none';
}
document.querySelector('[name="status"]').addEventListener('change', toggleRejectionReason);
toggleRejectionReason();
</script>
