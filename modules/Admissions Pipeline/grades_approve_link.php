<?php
/*
Admissions Pipeline — grades_approve_link.php
Link an imported grade record to a pipeline lead.
*/

use Gibbon\Forms\Form;
use Gibbon\Module\AdmissionsPipeline\Domain\GradeImportGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/grades_approve.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$gradeID = $_GET['admissionsPipelineGradeImportID'] ?? '';

if (empty($gradeID)) {
    $page->addError(__('No grade record specified.'));
    return;
}

$gradeGateway = $container->get(GradeImportGateway::class);
$grade = $gradeGateway->getByID($gradeID);

if (empty($grade)) {
    $page->addError(__('Grade record not found.'));
    return;
}

$page->breadcrumbs
    ->add(__('Grade Approval'), 'grades_approve.php')
    ->add(__('Link to Lead'));

$leads = $pdo->select(
    "SELECT admissionsPipelineLeadID, CONCAT(preferredName, ' ', surname, ' (', email, ')') AS leadName
     FROM admissionsPipelineLead
     WHERE gibbonSchoolYearID = :yr AND status NOT IN ('Withdrawn')
     ORDER BY surname, preferredName",
    ['yr' => $session->get('gibbonSchoolYearID')]
)->fetchAll(\PDO::FETCH_KEY_PAIR);

$form = Form::create('linkGrade', $session->get('absoluteURL') . '/modules/Admissions Pipeline/grades_approve_linkProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('admissionsPipelineGradeImportID', $gradeID);

$form->addRow()->addHeading(__('Link grade to pipeline lead'));

$row = $form->addRow();
    $row->addLabel('_subject', __('Subject'));
    $row->addContent(htmlspecialchars($grade['subject'] ?? ''));

$row = $form->addRow();
    $row->addLabel('_grade', __('Grade'));
    $row->addContent(htmlspecialchars($grade['grade'] ?? ''));

$row = $form->addRow();
    $row->addLabel('admissionsPipelineLeadID', __('Pipeline lead'));
    $row->addSelect('admissionsPipelineLeadID')
        ->fromArray(['' => __('-- Select lead --')] + $leads)
        ->required();

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit(__('Link'));

echo $form->getOutput();
