<?php
/*
Admissions Pipeline — docs_types_add.php
*/

use Gibbon\Forms\Form;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_types.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$page->breadcrumbs
    ->add(__('Document Types'), 'docs_types.php')
    ->add(__('Add Document Type'));

// Build programme list from existing leads for autocomplete hint
$programmes = $pdo->select(
    "SELECT DISTINCT programmeInterest FROM admissionsPipelineLead
     WHERE programmeInterest != '' ORDER BY programmeInterest"
)->fetchAll(\PDO::FETCH_COLUMN);

// Build form group list
$formGroups = $pdo->select(
    "SELECT gibbonFormGroupID, name FROM gibbonFormGroup
     WHERE gibbonSchoolYearID = :yr ORDER BY name",
    ['yr' => $session->get('gibbonSchoolYearID')]
)->fetchAll(\PDO::FETCH_KEY_PAIR);

$form = Form::create('addDocType', $session->get('absoluteURL') . '/modules/Admissions Pipeline/docs_types_addProcess.php');
$form->addHiddenValue('address', $session->get('address'));

$form->addRow()->addHeading(__('Document details'));

$row = $form->addRow();
    $row->addLabel('name', __('Document name'))
        ->description(__('e.g. Passport copy, Degree certificate, Reference letter'));
    $row->addTextField('name')->required()->maxLength(120);

$row = $form->addRow();
    $row->addLabel('description', __('Instructions for applicant'))
        ->description(__('Shown to the applicant in their self-service view.'));
    $row->addTextArea('description')->setRows(3)->maxLength(500);

$row = $form->addRow();
    $row->addLabel('required', __('Required'));
    $row->addYesNo('required')->selected('Y');

$row = $form->addRow();
    $row->addLabel('allowApplicantUpload', __('Allow applicant to upload'))
        ->description(__('If No, only staff can attach the document.'));
    $row->addYesNo('allowApplicantUpload')->selected('Y');

$row = $form->addRow();
    $row->addLabel('acceptedFileTypes', __('Accepted file types'))
        ->description(__('Comma-separated extensions, e.g. pdf,jpg,png,doc,docx'));
    $row->addTextField('acceptedFileTypes')->setValue('pdf,jpg,jpeg,png,doc,docx')->maxLength(255);

$row = $form->addRow();
    $row->addLabel('maxFileSizeMB', __('Max file size (MB)'));
    $row->addNumber('maxFileSizeMB')->setValue(5)->minimum(1)->maximum(50);

$form->addRow()->addHeading(__('Scope — which applicants need this document?'));

$row = $form->addRow();
    $row->addLabel('programmeFilter', __('Limit to programmes'))
        ->description(__('Leave blank to apply to all programmes. Otherwise enter comma-separated programme names exactly as entered on the lead record.'));
    $row->addTextField('programmeFilter')->maxLength(255);

if (!empty($formGroups)) {
    $row = $form->addRow();
        $row->addLabel('formGroupFilter', __('Limit to form groups'))
            ->description(__('Leave blank to apply to all. Select one or more form groups.'));
        $row->addSelect('formGroupFilter')
            ->fromArray(['' => '-- All form groups --'] + $formGroups)
            ->selectMultiple();
}

$row = $form->addRow();
    $row->addLabel('sortOrder', __('Sort order'))
        ->description(__('Lower numbers appear first in the checklist.'));
    $row->addNumber('sortOrder')->setValue(0)->minimum(0)->maximum(999);

$row = $form->addRow();
    $row->addLabel('active', __('Active'));
    $row->addYesNo('active')->selected('Y');

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit();

echo $form->getOutput();
