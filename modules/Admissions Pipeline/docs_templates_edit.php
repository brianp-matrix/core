<?php
/*
Admissions Pipeline — docs_templates_edit.php
*/

use Gibbon\Forms\Form;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentTemplateGateway;
use Gibbon\Module\AdmissionsPipeline\ProgrammeHelper;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_templates.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$id      = intval($_GET['admissionsPipelineDocumentTemplateID'] ?? 0);
$gateway = $container->get(DocumentTemplateGateway::class);
$tpl     = $gateway->getByID($id);

if (empty($tpl)) {
    $page->addError(__('Template not found.')); return;
}

$page->breadcrumbs
    ->add(__('Document Templates'), 'docs_templates.php')
    ->add(__('Edit template'));

$settingGateway = $container->get(SettingGateway::class);
$allProgrammes = ProgrammeHelper::getOptions($pdo, $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '', $session->get('gibbonSchoolYearID'));

$formGroups = $pdo->select(
    "SELECT gibbonFormGroupID, name FROM gibbonFormGroup WHERE gibbonSchoolYearID = :yr ORDER BY name",
    ['yr' => $session->get('gibbonSchoolYearID')]
)->fetchAll(\PDO::FETCH_KEY_PAIR);

$form = Form::create('editTemplate', $session->get('absoluteURL') . '/modules/Admissions Pipeline/docs_templates_editProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('admissionsPipelineDocumentTemplateID', $id);

$form->addRow()->addHeading(__('Template details'));

$row = $form->addRow();
    $row->addLabel('name', __('Document name'));
    $row->addTextField('name')->required()->maxLength(120)->setValue($tpl['name']);

$row = $form->addRow();
    $row->addLabel('description', __('Instructions for applicant'));
    $row->addTextArea('description')->setRows(2)->setValue($tpl['description']);

$row = $form->addRow();
    $row->addLabel('isRequired', __('Required'));
    $row->addYesNo('isRequired')->selected($tpl['isRequired']);

$form->addRow()->addHeading(__('File constraints'));

$row = $form->addRow();
    $row->addLabel('acceptedFileTypes', __('Accepted file types'));
    $row->addTextField('acceptedFileTypes')->maxLength(120)->required()->setValue($tpl['acceptedFileTypes']);

$row = $form->addRow();
    $row->addLabel('maxFileSizeMB', __('Max file size (MB)'));
    $row->addNumber('maxFileSizeMB')->minimum(1)->maximum(50)->required()->setValue($tpl['maxFileSizeMB']);

$form->addRow()->addHeading(__('Scope'));

$programmeOptions = array_combine($allProgrammes, $allProgrammes);

$row = $form->addRow();
    $row->addLabel('scope', __('Applies to'));
    $row->addSelect('scope')
        ->fromArray(['Global' => __('All leads (Global)'), 'Programme' => __('Specific programme'), 'FormGroup' => __('Specific form group')])
        ->required()->selected($tpl['scope']);

$row = $form->addRow()->addClass('scope-programme');
    $row->addLabel('scopeValueProgramme', __('Programme'));
    $row->addSelect('scopeValueProgramme')
        ->fromArray(['' => __('-- Select --')] + $programmeOptions)
        ->selected($tpl['scope'] === 'Programme' ? $tpl['scopeValue'] : '');

$row = $form->addRow()->addClass('scope-formgroup');
    $row->addLabel('scopeValueFormGroup', __('Form group'));
    $row->addSelect('scopeValueFormGroup')
        ->fromArray(['' => __('-- Select --')] + $formGroups)
        ->selected($tpl['scope'] === 'FormGroup' ? $tpl['scopeValue'] : '');

$row = $form->addRow();
    $row->addLabel('sortOrder', __('Sort order'));
    $row->addNumber('sortOrder')->minimum(0)->maximum(999)->setValue($tpl['sortOrder']);

$row = $form->addRow();
    $row->addLabel('active', __('Active'));
    $row->addYesNo('active')->selected($tpl['active']);

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit();

echo $form->getOutput();
?>
<script>
function updateScopeFields() {
    var scope = document.querySelector('[name="scope"]').value;
    document.querySelectorAll('.scope-programme').forEach(function(el) { el.style.display = scope === 'Programme' ? '' : 'none'; });
    document.querySelectorAll('.scope-formgroup').forEach(function(el) { el.style.display = scope === 'FormGroup' ? '' : 'none'; });
}
document.querySelector('[name="scope"]').addEventListener('change', updateScopeFields);
updateScopeFields();
</script>
