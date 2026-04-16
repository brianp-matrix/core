<?php
/*
Admissions Pipeline — eligibility_criteria_edit.php
*/

use Gibbon\Forms\Form;
use Gibbon\Forms\DatabaseFormFactory;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\ProgrammeHelper;
use Gibbon\Module\AdmissionsPipeline\Domain\EligibilityCriteriaGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/eligibility_criteria.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$id = $_GET['admissionsPipelineEligibilityCriteriaID'] ?? '';
$gateway = $container->get(EligibilityCriteriaGateway::class);
$criterion = $gateway->getByID($id);

if (empty($criterion)) {
    $page->addError(__('Criterion not found.'));
    return;
}

$page->breadcrumbs
    ->add(__('Manage Eligibility Criteria'), 'eligibility_criteria.php')
    ->add(__('Edit Criterion'));

$settingGateway = $container->get(SettingGateway::class);
$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$programmeOptions = ProgrammeHelper::getOptions($pdo, $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '', $gibbonSchoolYearID);

// Convert passValue JSON back to raw string for the field
$passValueData = json_decode($criterion['passValue'] ?? '{}', true) ?: [];
$passValueRaw = '';
switch ($criterion['type']) {
    case 'yes_no':
        $passValueRaw = $passValueData['value'] ?? 'Y';
        break;
    case 'numeric_min':
        $passValueRaw = $passValueData['min'] ?? '';
        break;
    case 'numeric_max':
        $passValueRaw = $passValueData['max'] ?? '';
        break;
    case 'numeric_range':
        $passValueRaw = ($passValueData['min'] ?? '') . ',' . ($passValueData['max'] ?? '');
        break;
    case 'select_one':
        $passValueRaw = implode(',', $passValueData['options'] ?? []);
        break;
}

$form = Form::create('editEligibilityCriteria', $session->get('absoluteURL') . '/modules/Admissions Pipeline/eligibility_criteria_editProcess.php');
$form->setFactory(DatabaseFormFactory::create($pdo));
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('admissionsPipelineEligibilityCriteriaID', $id);

$form->addRow()->addHeading(__('Criterion Details'));

$row = $form->addRow();
    $row->addLabel('name', __('Name'));
    $row->addTextField('name')->required()->maxLength(120)->setValue($criterion['name']);

$row = $form->addRow();
    $row->addLabel('description', __('Description'));
    $row->addTextArea('description')->setRows(3)->setValue($criterion['description']);

$row = $form->addRow();
    $row->addLabel('type', __('Type'));
    $row->addSelect('type')->fromArray([
        'yes_no'        => __('Yes / No'),
        'numeric_min'   => __('Numeric (minimum)'),
        'numeric_max'   => __('Numeric (maximum)'),
        'numeric_range' => __('Numeric (range)'),
        'select_one'    => __('Select One'),
        'freetext'      => __('Free Text (admin review only)'),
    ])->required()->selected($criterion['type']);

$form->addRow()->addHeading(__('Pass Criteria'));

$row = $form->addRow();
    $row->addLabel('passValueRaw', __('Pass Value'));
    $row->addTextField('passValueRaw')->maxLength(255)->setValue($passValueRaw);

$form->addRow()->addHeading(__('Scope'));

$row = $form->addRow();
    $row->addLabel('programme', __('Programme'));
    $row->addSelect('programme')->fromArray(['' => __('-- All Programmes --')] + $programmeOptions)->selected($criterion['programme'] ?? '');

$row = $form->addRow();
    $row->addLabel('isRequired', __('Required'));
    $row->addYesNo('isRequired')->required()->selected($criterion['isRequired']);

$row = $form->addRow();
    $row->addLabel('active', __('Active'));
    $row->addYesNo('active')->required()->selected($criterion['active']);

$row = $form->addRow();
    $row->addLabel('sortOrder', __('Sort Order'));
    $row->addNumber('sortOrder')->setValue($criterion['sortOrder'])->minimum(0)->maximum(999);

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit();

echo $form->getOutput();
