<?php
/*
Admissions Pipeline — leads_enquiries.php
Staff page: triage pending web enquiries — accept (create lead) or mark as spam.
*/

use Gibbon\Forms\Form;
use Gibbon\Forms\DatabaseFormFactory;
use Gibbon\Services\Format;
use Gibbon\Module\AdmissionsPipeline\Domain\WebEnquiryGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/leads_manage.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs
    ->add(__('Manage Leads'), 'leads_manage.php')
    ->add(__('Triage Web Enquiries'));

$enquiryGateway = $container->get(WebEnquiryGateway::class);
$pending        = $enquiryGateway->getPendingEnquiries();

if (empty($pending)) {
    $page->addMessage(__('There are no pending web enquiries to triage.'));
    return;
}

echo '<p class="text-sm text-gray-500 mb-4">' . sprintf(__('%d pending enquiry(ies) awaiting triage.'), count($pending)) . '</p>';

foreach ($pending as $enquiry) {
    $eid = $enquiry['admissionsPipelineWebEnquiryID'];

    echo '<div class="mb-6 p-4 border rounded-lg bg-white">';
    echo '<div class="flex justify-between items-start mb-2">';
    echo '<div>';
    echo '<strong>' . htmlspecialchars($enquiry['preferredName'] . ' ' . $enquiry['surname']) . '</strong>';
    echo ' &bull; <a href="mailto:' . htmlspecialchars($enquiry['email']) . '">' . htmlspecialchars($enquiry['email']) . '</a>';
    if ($enquiry['phone']) echo ' &bull; ' . htmlspecialchars($enquiry['phone']);
    echo '</div>';
    echo '<span class="text-xs text-gray-400">' . Format::dateTimeReadable($enquiry['timestamp']) . '</span>';
    echo '</div>';
    if ($enquiry['programme']) echo '<p class="text-sm"><strong>' . __('Programme:') . '</strong> ' . htmlspecialchars($enquiry['programme']) . '</p>';
    if ($enquiry['message'])   echo '<p class="text-sm mt-1 text-gray-600">' . nl2br(htmlspecialchars($enquiry['message'])) . '</p>';

    // Accept form (creates a lead)
    $form = Form::create('triage_' . $eid, $session->get('absoluteURL') . '/modules/Admissions Pipeline/leads_enquiry_triageProcess.php');
    $form->setFactory(DatabaseFormFactory::create($pdo));
    $form->addHiddenValue('address', $session->get('address'));
    $form->addHiddenValue('admissionsPipelineWebEnquiryID', $eid);
    $form->addHiddenValue('action', 'accept');

    $row = $form->addRow();
        $row->addLabel('gibbonPersonIDOwner', __('Assign to'));
        $row->addSelectStaff('gibbonPersonIDOwner')->placeholder(__('-- Unassigned --'));

    $row = $form->addRow();
        $col = $row->addColumn()->setClass('flex gap-2 mt-2');
        $col->addSubmit(__('Accept — create lead'));
        $spamBtn = '<a href="' . $session->get('absoluteURL') . '/modules/Admissions Pipeline/leads_enquiry_triageProcess.php&admissionsPipelineWebEnquiryID=' . $eid . '&action=spam&address=' . urlencode($session->get('address')) . '" class="button text-red-600 border-red-200">' . __('Mark as spam') . '</a>';
        $col->addContent($spamBtn);

    echo $form->getOutput();
    echo '</div>';
}
