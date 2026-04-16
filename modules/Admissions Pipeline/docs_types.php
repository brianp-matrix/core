<?php
/*
Admissions Pipeline — docs_types.php
Staff: manage the library of required document types.
*/

use Gibbon\Services\Format;
use Gibbon\Tables\DataTable;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Module\AdmissionsPipeline\Domain\DocumentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/docs_types.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Document Types'));

$documentGateway = $container->get(DocumentGateway::class);
$types           = $documentGateway->getAllDocumentTypes(false);

$table = DataTable::create('documentTypes');
$table->setTitle(__('Required document types'));

$table->addHeaderAction('add', __('Add Document Type'))
    ->setURL('/modules/Admissions Pipeline/docs_types_add.php')
    ->displayLabel();

$table->addColumn('sortOrder', __('Order'))->width('60px');

$table->addColumn('name', __('Document name'))
    ->format(function ($row) {
        return '<strong>' . htmlspecialchars($row['name']) . '</strong>'
             . (!empty($row['description'])
                ? '<div class="text-xs text-gray-500 mt-0.5">' . htmlspecialchars($row['description']) . '</div>'
                : '');
    });

$table->addColumn('required', __('Required'))
    ->format(fn($row) => $row['required'] === 'Y'
        ? '<span class="text-green-700 font-medium text-xs">Yes</span>'
        : '<span class="text-gray-400 text-xs">Optional</span>');

$table->addColumn('allowApplicantUpload', __('Applicant upload'))
    ->format(fn($row) => $row['allowApplicantUpload'] === 'Y'
        ? '<span class="text-blue-700 text-xs">Allowed</span>'
        : '<span class="text-gray-400 text-xs">Staff only</span>');

$table->addColumn('programmeFilter', __('Applies to programme'))
    ->format(fn($row) => empty($row['programmeFilter'])
        ? '<span class="text-gray-400 text-xs">All programmes</span>'
        : '<span class="text-xs">' . htmlspecialchars($row['programmeFilter']) . '</span>');

$table->addColumn('formGroupFilter', __('Applies to form group'))
    ->format(fn($row) => empty($row['formGroupFilter'])
        ? '<span class="text-gray-400 text-xs">All groups</span>'
        : '<span class="text-xs">' . htmlspecialchars($row['formGroupFilter']) . '</span>');

$table->addColumn('active', __('Active'))
    ->format(fn($row) => $row['active'] === 'Y'
        ? '<span class="text-green-700 text-xs">Active</span>'
        : '<span class="text-red-500 text-xs">Inactive</span>');

$table->addActionColumn()
    ->addParam('admissionsPipelineDocumentTypeID')
    ->format(function ($row, $actions) {
        $actions->addAction('edit', __('Edit'))
            ->setURL('/modules/Admissions Pipeline/docs_types_edit.php');
        $actions->addAction('delete', __('Delete'))
            ->setURL('/modules/Admissions Pipeline/docs_types_delete.php');
    });

// Wrap types in a simple result set
$results = new \Gibbon\Domain\DataSet($types);
echo $table->render($results);
