<?php
/*
Admissions Pipeline — eligibility_criteria_add.php
Add a new eligibility criterion.
*/

use Gibbon\Forms\Form;
use Gibbon\Forms\DatabaseFormFactory;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\ProgrammeHelper;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/eligibility_criteria.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs
    ->add(__('Manage Eligibility Criteria'), 'eligibility_criteria.php')
    ->add(__('Add Criterion'));

$settingGateway = $container->get(SettingGateway::class);
$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$programmeOptions = ProgrammeHelper::getOptions($pdo, $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '', $gibbonSchoolYearID);

$form = Form::create('addEligibilityCriteria', $session->get('absoluteURL') . '/modules/Admissions Pipeline/eligibility_criteria_addProcess.php');
$form->setFactory(DatabaseFormFactory::create($pdo));
$form->addHiddenValue('address', $session->get('address'));

$form->addRow()->addHeading(__('Criterion Details'));

$row = $form->addRow();
    $row->addLabel('name', __('Name'))->description(__('Short label shown to applicants (e.g. "Minimum age", "English proficiency").'));
    $row->addTextField('name')->required()->maxLength(120);

$row = $form->addRow();
    $row->addLabel('description', __('Description'))->description(__('Explanatory text shown below the criterion.'));
    $row->addTextArea('description')->setRows(3);

$row = $form->addRow();
    $row->addLabel('type', __('Type'));
    $row->addSelect('type')->fromArray([
        'yes_no'        => __('Yes / No'),
        'numeric_min'   => __('Numeric (minimum)'),
        'numeric_max'   => __('Numeric (maximum)'),
        'numeric_range' => __('Numeric (range)'),
        'select_one'    => __('Select One'),
        'freetext'      => __('Free Text (admin review only)'),
    ])->required();

$form->addRow()->addHeading(__('Pass Criteria'));

$row = $form->addRow();
    $row->addLabel('passValueRaw', __('Pass Value'))->description(__('For yes_no: Y or N. For numeric_min: minimum value. For numeric_max: maximum value. For numeric_range: min,max. For select_one: comma-separated acceptable values.'));
    $row->addTextField('passValueRaw')->maxLength(255);

$form->addRow()->addHeading(__('Scope'));

$row = $form->addRow();
    $row->addLabel('programme', __('Programme'))->description(__('Leave blank to apply to all programmes.'));
    $row->addSelect('programme')->fromArray(['' => __('-- All Programmes --')] + $programmeOptions);

$row = $form->addRow();
    $row->addLabel('isRequired', __('Required'));
    $row->addYesNo('isRequired')->required()->selected('Y');

$row = $form->addRow();
    $row->addLabel('active', __('Active'));
    $row->addYesNo('active')->required()->selected('Y');

$row = $form->addRow();
    $row->addLabel('sortOrder', __('Sort Order'));
    $row->addNumber('sortOrder')->setValue(0)->minimum(0)->maximum(999);

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit();

echo $form->getOutput();
