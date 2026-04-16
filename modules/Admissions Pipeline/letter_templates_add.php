<?php
/*
Admissions Pipeline — letter_templates_add.php
*/

use Gibbon\Forms\Form;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/letter_templates.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$page->breadcrumbs
    ->add(__('Letter Templates'), 'letter_templates.php')
    ->add(__('Add Template'));

$form = Form::create('addLetterTemplate', $session->get('absoluteURL') . '/modules/Admissions Pipeline/letter_templates_addProcess.php');
$form->addHiddenValue('address', $session->get('address'));

$form->addRow()->addHeading(__('Template Details'));

$row = $form->addRow();
    $row->addLabel('name', __('Template Name'))->description(__('e.g. Unconditional Offer Letter, Enrolment Confirmation'));
    $row->addTextField('name')->required()->maxLength(120);

$row = $form->addRow();
    $row->addLabel('type', __('Type'))->description(__('Used to suggest this template when generating letters for matching decisions.'));
    $row->addSelect('type')
        ->fromArray([
            'Offer'             => __('Offer'),
            'Conditional Offer' => __('Conditional Offer'),
            'Enrolment'         => __('Enrolment'),
            'Transcript'        => __('Transcript'),
            'Custom'            => __('Custom'),
        ])
        ->required()
        ->selected('Custom');

$row = $form->addRow();
    $row->addLabel('active', __('Active'));
    $row->addYesNo('active')->selected('Y');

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
    $row->addTextArea('bodyHtml')->setRows(20)->required();

$form->addRow()->addHeading(__('Optional Header & Footer'));

$row = $form->addRow();
    $row->addLabel('headerHtml', __('Header HTML'))
        ->description(__('Optional. Rendered at the top of every PDF page (e.g. school logo, name).'));
    $row->addTextArea('headerHtml')->setRows(5);

$row = $form->addRow();
    $row->addLabel('footerHtml', __('Footer HTML'))
        ->description(__('Optional. Rendered at the bottom of every PDF page (e.g. address, page number). Use {PAGENO} and {nbpg} for page numbering.'));
    $row->addTextArea('footerHtml')->setRows(5);

$row = $form->addRow();
    $row->addFooter();
    $row->addSubmit();

echo $form->getOutput();
