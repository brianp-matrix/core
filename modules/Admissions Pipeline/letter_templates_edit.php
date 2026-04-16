<?php
/*
Admissions Pipeline — letter_templates_edit.php
*/

use Gibbon\Forms\Form;
use Gibbon\Module\AdmissionsPipeline\Domain\LetterTemplateGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/letter_templates.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$id      = intval($_GET['admissionsPipelineLetterTemplateID'] ?? 0);
$gateway = $container->get(LetterTemplateGateway::class);
$tpl     = $gateway->getByID($id);

if (empty($tpl)) {
    $page->addError(__('Template not found.')); return;
}

$page->breadcrumbs
    ->add(__('Letter Templates'), 'letter_templates.php')
    ->add(__('Edit Template'));

$form = Form::create('editLetterTemplate', $session->get('absoluteURL') . '/modules/Admissions Pipeline/letter_templates_editProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('admissionsPipelineLetterTemplateID', $id);

$form->addRow()->addHeading(__('Template Details'));

$row = $form->addRow();
    $row->addLabel('name', __('Template Name'));
    $row->addTextField('name')->required()->maxLength(120)->setValue($tpl['name']);

$row = $form->addRow();
    $row->addLabel('type', __('Type'));
    $row->addSelect('type')
        ->fromArray([
            'Offer'             => __('Offer'),
            'Conditional Offer' => __('Conditional Offer'),
            'Enrolment'         => __('Enrolment'),
            'Transcript'        => __('Transcript'),
            'Custom'            => __('Custom'),
        ])
        ->required()
        ->selected($tpl['type']);

$row = $form->addRow();
    $row->addLabel('active', __('Active'));
    $row->addYesNo('active')->selected($tpl['active']);

$form->addRow()->addHeading(__('Merge Tags Reference'));

$mergeTagsHelp = <<<HTML
<div style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:6px;padding:12px 16px;font-size:12px;line-height:1.8;">
    <strong>Available merge tags — paste these into your template HTML:</strong><br>
    <code>{{studentName}}</code> — Student full name (preferred + surname)<br>
    <code>{{studentFirstName}}</code> — First/preferred name only<br>
    <code>{{studentSurname}}</code> — Surname only<br>
    <code>{{studentEmail}}</code> — Student email address<br>
    <code>{{studentDOB}}</code> — Date of birth (formatted)<br>
    <code>{{programme}}</code> — Programme of interest<br>
    <code>{{intakeYear}}</code> — Intake year<br>
    <code>{{decision}}</code> — Board decision<br>
    <code>{{conditions}}</code> — Conditions text (for conditional offers)<br>
    <code>{{score}}</code> — Weighted assessment score percentage<br>
    <code>{{date}}</code> — Today&#39;s date (formatted)<br>
    <code>{{organisationName}}</code> — School / organisation name<br>
    <code>{{organisationEmail}}</code> — Organisation email<br>
    <code>{{organisationAddress}}</code> — Organisation address<br>
    <em>Transcript templates only:</em> <code>{{gradesTable}}</code> — Renders the approved grades as an HTML table
</div>
HTML;

$row = $form->addRow();
    $row->addContent($mergeTagsHelp);

$form->addRow()->addHeading(__('Template Content'));

$row = $form->addRow();
    $row->addLabel('bodyHtml', __('Body HTML'))
        ->description(__('Full HTML content for the main letter body. Use merge tags above.'));
    $row->addTextArea('bodyHtml')->setRows(20)->required()->setValue($tpl['bodyHtml']);

$form->addRow()->addHeading(__('Optional Header & Footer'));

$row = $form->addRow();
    $row->addLabel('headerHtml', __('Header HTML'))
        ->description(__('Optional. Rendered at the top of every PDF page.'));
    $row->addTextArea('headerHtml')->setRows(5)->setValue($tpl['headerHtml'] ?? '');

$row = $form->addRow();
    $row->addLabel('footerHtml', __('Footer HTML'))
        ->description(__('Optional. Rendered at the bottom of every PDF page. Use {PAGENO} and {nbpg} for page numbers.'));
    $row->addTextArea('footerHtml')->setRows(5)->setValue($tpl['footerHtml'] ?? '');

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit();

echo $form->getOutput();
