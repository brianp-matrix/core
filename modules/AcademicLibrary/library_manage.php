<?php
use Gibbon\Tables\DataTable;
use Gibbon\Services\Format;
use Gibbon\Module\AcademicLibrary\Domain\ResourceGateway;

if (!isActionAccessible($guid, $connection2, '/modules/AcademicLibrary/library_manage.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$page->breadcrumbs->add(__('Manage Resources'));
$page->return->addReturns(['success0' => __('Resource saved successfully.'), 'success1' => __('Resource deleted.')]);

$gateway = $container->get(ResourceGateway::class);

$criteria = $gateway->newQueryCriteria(true)
    ->searchBy($gateway->getSearchableColumns(), $_GET['search'] ?? '')
    ->sortBy(['r.year'], 'DESC')
    ->fromPOST();

$resources = $gateway->queryAllResources($criteria);

$table = DataTable::createPaginated('libraryResources', $criteria);
$table->setTitle(__('Academic Resources'));

$table->addHeaderAction('add', __('Add Resource'))
    ->setURL('/modules/AcademicLibrary/library_manage_add.php')
    ->displayLabel();

$table->addColumn('title', __('Title'))
    ->format(function ($row) {
        $title = Format::truncate(htmlspecialchars($row['title']), 60);
        if ($row['isOA'] === 'Y') $title .= ' <span class="text-xs px-1 rounded bg-yellow-100 text-yellow-700">OA</span>';
        return $title;
    });
$table->addColumn('authors', __('Authors'))->format(function ($row) { return Format::truncate($row['authors'] ?? '', 30); });
$table->addColumn('journal', __('Journal'));
$table->addColumn('year', __('Year'));
$table->addColumn('resourceType', __('Type'));
$table->addColumn('subjectArea', __('Subject'));
$table->addColumn('active', __('Active'))->format(Format::using('yesNo', 'active'));

$table->addActionColumn()
    ->addParam('academicLibraryResourceID')
    ->format(function ($row, $actions) {
        $actions->addAction('edit', __('Edit'))
            ->setURL('/modules/AcademicLibrary/library_manage_edit.php');
        $actions->addAction('delete', __('Delete'))
            ->setURL('/modules/AcademicLibrary/library_manage_delete.php');
    });

echo $table->render($resources);
