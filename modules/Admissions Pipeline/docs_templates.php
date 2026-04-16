<?php
/*
Admissions Pipeline — docs_templates.php
Staff: manage document checklist templates.
*/

use Gibbon\Tables\DataTable;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentTemplateGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_templates.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Document Templates'));

$gateway  = $container->get(DocumentTemplateGateway::class);
$criteria = $gateway->newQueryCriteria(true)
    ->sortBy(['scope', 'scopeValue', 'sortOrder', 'name'])
    ->fromPOST();

$templates = $gateway->queryTemplates($criteria);

$table = DataTable::createPaginated('docTemplates', $criteria);
$table->setTitle(__('Document checklist templates'));

$table->addHeaderAction('add', __('Add template'))
    ->setURL('/modules/Admissions Pipeline/docs_templates_add.php')
    ->displayLabel();

$table->addColumn('name', __('Document name'))->sortable();

$table->addColumn('scope', __('Applies to'))
    ->format(function ($row) {
        if ($row['scope'] === 'Global') return '<em>' . __('All leads') . '</em>';
        return htmlspecialchars($row['scope'] . ': ' . ($row['scopeValue'] ?? ''));
    });

$table->addColumn('isRequired', __('Required'))
    ->format(fn($row) => $row['isRequired'] === 'Y'
        ? '<span style="color:#059669;font-weight:500">' . __('Yes') . '</span>'
        : '<span style="color:#6B7280">'  . __('No')  . '</span>');

$table->addColumn('acceptedFileTypes', __('File types'))
    ->format(fn($row) => '<code style="font-size:11px">' . htmlspecialchars($row['acceptedFileTypes']) . '</code>');

$table->addColumn('maxFileSizeMB', __('Max size'))
    ->format(fn($row) => $row['maxFileSizeMB'] . ' MB');

$table->addColumn('active', __('Active'))
    ->format(fn($row) => $row['active'] === 'Y' ? __('Yes') : __('No'));

$table->addActionColumn()
    ->addParam('admissionsPipelineDocumentTemplateID')
    ->format(function ($row, $actions) {
        $actions->addAction('edit',   __('Edit'))  ->setURL('/modules/Admissions Pipeline/docs_templates_edit.php');
        $actions->addAction('delete', __('Delete'))->setURL('/modules/Admissions Pipeline/docs_templates_delete.php');
    });

echo $table->render($templates);
