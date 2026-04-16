<?php
/*
Admissions Pipeline — letter_templates_delete.php
*/

use Gibbon\Forms\Prefab\DeleteForm;
use Gibbon\Module\AdmissionsPipeline\Domain\LetterTemplateGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/letter_templates.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$id  = intval($_GET['admissionsPipelineLetterTemplateID'] ?? 0);
$tpl = $container->get(LetterTemplateGateway::class)->getByID($id);

if (empty($tpl)) {
    $page->addError(__('Template not found.')); return;
}

$page->breadcrumbs
    ->add(__('Letter Templates'), 'letter_templates.php')
    ->add(__('Delete Template'));

$form = DeleteForm::createForm($session->get('absoluteURL') . '/modules/Admissions Pipeline/letter_templates_deleteProcess.php');
$form->addHiddenValue('admissionsPipelineLetterTemplateID', $id);
echo $form->getOutput();
