<?php
/*
Admissions Pipeline — docs_templates_add.php
*/

use Gibbon\Forms\Form;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentTemplateGateway;
use Gibbon\Module\AdmissionsPipeline\ProgrammeHelper;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_templates.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$page->breadcrumbs
    ->add(__('Document Templates'), 'docs_templates.php')
    ->add(__('Add template'));

$gateway = $container->get(DocumentTemplateGateway::class);
$settingGateway = $container->get(SettingGateway::class);
$allProgrammes = ProgrammeHelper::getOptions($pdo, $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '', $session->get('gibbonSchoolYearID'));

// Form groups
$formGroups = $pdo->select(
    "SELECT gibbonFormGroupID, name FROM gibbonFormGroup
     WHERE gibbonSchoolYearID = :yr ORDER BY name",
    ['yr' => $session->get('gibbonSchoolYearID')]
)->fetchAll(\PDO::FETCH_KEY_PAIR);

$form = Form::create('addTemplate', $session->get('absoluteURL') . '/modules/Admissions Pipeline/docs_templates_addProcess.php');
$form->addHiddenValue('address', $session->get('address'));

$form->addRow()->addHeading(__('Template details'));

$row = $form->addRow();
    $row->addLabel('name', __('Document name'))->description(__('e.g. Passport copy, Degree certificate, Reference letter.'));
    $row->addTextField('name')->required()->maxLength(120);

$row = $form->addRow();
    $row->addLabel('description', __('Instructions for applicant'))->description(__('Shown below the document name in the applicant upload view.'));
    $row->addTextArea('description')->setRows(2);

$row = $form->addRow();
    $row->addLabel('isRequired', __('Required'));
    $row->addYesNo('isRequired')->selected('Y');

$form->addRow()->addHeading(__('File constraints'));

$row = $form->addRow();
    $row->addLabel('acceptedFileTypes', __('Accepted file types'))->description(__('Comma-separated extensions, e.g. pdf,jpg,png'));
    $row->addTextField('acceptedFileTypes')->setValue('pdf,jpg,jpeg,png,doc,docx')->maxLength(120)->required();

$row = $form->addRow();
    $row->addLabel('maxFileSizeMB', __('Max file size (MB)'));
    $row->addNumber('maxFileSizeMB')->setValue(5)->minimum(1)->maximum(50)->required();

$form->addRow()->addHeading(__('Scope'));

$row = $form->addRow();
    $row->addLabel('scope', __('Applies to'))->description(__('Global = all leads. Programme = only leads interested in that programme. Form group = only leads linked to that form group.'));
    $row->addSelect('scope')
        ->fromArray(['Global' => __('All leads (Global)'), 'Programme' => __('Specific programme'), 'FormGroup' => __('Specific form group')])
        ->required()->selected('Global')
        ->addData('scope-selector', '1');

// Programme selector (shown when scope = Programme)
$programmeOptions = array_combine($allProgrammes, $allProgrammes);
$row = $form->addRow()->addClass('scope-programme');
    $row->addLabel('scopeValueProgramme', __('Programme'));
    $row->addSelect('scopeValueProgramme')
        ->fromArray(['' => __('-- Select --')] + $programmeOptions);

// Form group selector (shown when scope = FormGroup)
$row = $form->addRow()->addClass('scope-formgroup');
    $row->addLabel('scopeValueFormGroup', __('Form group'));
    $row->addSelect('scopeValueFormGroup')
        ->fromArray(['' => __('-- Select --')] + $formGroups);

$row = $form->addRow();
    $row->addLabel('sortOrder', __('Sort order'))->description(__('Lower numbers appear first in the checklist.'));
    $row->addNumber('sortOrder')->setValue(0)->minimum(0)->maximum(999);

$row = $form->addRow();
    $row->addLabel('active', __('Active'));
    $row->addYesNo('active')->selected('Y');

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit();

echo $form->getOutput();
?>
<script>
function updateScopeFields() {
    var scope = document.querySelector('[name="scope"]').value;
    document.querySelectorAll('.scope-programme').forEach(function(el) {
        el.style.display = scope === 'Programme' ? '' : 'none';
    });
    document.querySelectorAll('.scope-formgroup').forEach(function(el) {
        el.style.display = scope === 'FormGroup' ? '' : 'none';
    });
}
document.querySelector('[name="scope"]').addEventListener('change', updateScopeFields);
updateScopeFields();
</script>
