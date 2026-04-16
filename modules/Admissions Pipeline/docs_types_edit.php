<?php
/*
Admissions Pipeline — docs_types_edit.php
*/

use Gibbon\Forms\Form;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_types.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$typeID          = $_GET['admissionsPipelineDocumentTypeID'] ?? '';
$documentGateway = $container->get(DocumentGateway::class);
$type            = $documentGateway->getDocumentTypeByID($typeID);

if (empty($type)) { $page->addError(__('Document type not found.')); return; }

$page->breadcrumbs
    ->add(__('Document Types'), 'docs_types.php')
    ->add(__('Edit: ') . htmlspecialchars($type['name']));

$formGroups = $pdo->select(
    "SELECT gibbonFormGroupID, name FROM gibbonFormGroup
     WHERE gibbonSchoolYearID = :yr ORDER BY name",
    ['yr' => $session->get('gibbonSchoolYearID')]
)->fetchAll(\PDO::FETCH_KEY_PAIR);

$selectedGroups = !empty($type['formGroupFilter'])
    ? array_map('trim', explode(',', $type['formGroupFilter']))
    : [];

$form = Form::create('editDocType', $session->get('absoluteURL') . '/modules/Admissions Pipeline/docs_types_editProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('admissionsPipelineDocumentTypeID', $typeID);

$form->addRow()->addHeading(__('Document details'));

$row = $form->addRow();
    $row->addLabel('name', __('Document name'));
    $row->addTextField('name')->required()->maxLength(120)->setValue($type['name']);

$row = $form->addRow();
    $row->addLabel('description', __('Instructions for applicant'));
    $row->addTextArea('description')->setRows(3)->maxLength(500)->setValue($type['description']);

$row = $form->addRow();
    $row->addLabel('required', __('Required'));
    $row->addYesNo('required')->selected($type['required']);

$row = $form->addRow();
    $row->addLabel('allowApplicantUpload', __('Allow applicant to upload'));
    $row->addYesNo('allowApplicantUpload')->selected($type['allowApplicantUpload']);

$row = $form->addRow();
    $row->addLabel('acceptedFileTypes', __('Accepted file types'));
    $row->addTextField('acceptedFileTypes')->maxLength(255)->setValue($type['acceptedFileTypes']);

$row = $form->addRow();
    $row->addLabel('maxFileSizeMB', __('Max file size (MB)'));
    $row->addNumber('maxFileSizeMB')->setValue($type['maxFileSizeMB'])->minimum(1)->maximum(50);

$form->addRow()->addHeading(__('Scope'));

$row = $form->addRow();
    $row->addLabel('programmeFilter', __('Limit to programmes'));
    $row->addTextField('programmeFilter')->maxLength(255)->setValue($type['programmeFilter']);

if (!empty($formGroups)) {
    $row = $form->addRow();
        $row->addLabel('formGroupFilter', __('Limit to form groups'));
        $select = $row->addSelect('formGroupFilter')
            ->fromArray(['' => '-- All form groups --'] + $formGroups)
            ->selectMultiple();
    foreach ($selectedGroups as $sg) {
        if ($sg) $select->selected($sg);
    }
}

$row = $form->addRow();
    $row->addLabel('sortOrder', __('Sort order'));
    $row->addNumber('sortOrder')->setValue($type['sortOrder'])->minimum(0)->maximum(999);

$row = $form->addRow();
    $row->addLabel('active', __('Active'));
    $row->addYesNo('active')->selected($type['active']);

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit();

echo $form->getOutput();
