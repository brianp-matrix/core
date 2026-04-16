<?php
/*
Admissions Pipeline — letter_templates.php
Staff: manage letter / transcript templates.
*/

use Gibbon\Tables\DataTable;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Module\AdmissionsPipeline\Domain\LetterTemplateGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/letter_templates.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Letter Templates'));

// Seed default templates if the table is empty
$gateway     = $container->get(LetterTemplateGateway::class);
$countResult = $pdo->selectOne("SELECT COUNT(*) AS total FROM admissionsPipelineLetterTemplate");
$templateCount = is_array($countResult) ? ($countResult['total'] ?? 0) : (int)$countResult;
if ($templateCount == 0) {
    $defaults = require __DIR__ . '/letter_default_templates.php';
    foreach ($defaults as $tpl) {
        $gateway->insert(array_merge($tpl, [
            'gibbonPersonIDCreated' => $session->get('gibbonPersonID'),
            'timestampCreated'      => date('Y-m-d H:i:s'),
        ]));
    }
    $page->addSuccess(__('Default letter templates have been seeded automatically.'));
}

$criteria  = $gateway->newQueryCriteria(true)
    ->sortBy(['type', 'name'])
    ->fromPOST();

$templates = $gateway->queryTemplates($criteria);

$table = DataTable::createPaginated('letterTemplates', $criteria);
$table->setTitle(__('Letter & Transcript Templates'));

$table->addHeaderAction('add', __('Add Template'))
    ->setURL('/modules/Admissions Pipeline/letter_templates_add.php')
    ->displayLabel();

$table->addColumn('name', __('Template Name'))->sortable();

$table->addColumn('type', __('Type'))
    ->format(function ($row) {
        $colours = [
            'Offer'            => '#059669',
            'Conditional Offer'=> '#D97706',
            'Enrolment'        => '#2563EB',
            'Transcript'       => '#7C3AED',
            'Custom'           => '#6B7280',
        ];
        $c = $colours[$row['type']] ?? '#6B7280';
        return '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500;'
             . 'background:' . $c . '20;color:' . $c . ';border:1px solid ' . $c . '40">'
             . htmlspecialchars($row['type']) . '</span>';
    });

$table->addColumn('active', __('Active'))
    ->format(fn($row) => $row['active'] === 'Y'
        ? '<span style="color:#059669;font-weight:500">' . __('Yes') . '</span>'
        : '<span style="color:#6B7280">'  . __('No')  . '</span>');

$table->addActionColumn()
    ->addParam('admissionsPipelineLetterTemplateID')
    ->format(function ($row, $actions) {
        $actions->addAction('edit',   __('Edit'))  ->setURL('/modules/Admissions Pipeline/letter_templates_edit.php');
        $actions->addAction('delete', __('Delete'))->setURL('/modules/Admissions Pipeline/letter_templates_delete.php');
    });

echo $table->render($templates);
