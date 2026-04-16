<?php
/*
Admissions Pipeline — ratification_settings.php
Manage ratification criteria — the checklist of requirements for academic record ratification.
*/

use Gibbon\Services\Format;
use Gibbon\Tables\DataTable;
use Gibbon\Module\AdmissionsPipeline\Domain\RatificationConfigGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/ratification_settings.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Ratification Configuration'));

$gateway = $container->get(RatificationConfigGateway::class);

$criteria = $gateway->newQueryCriteria(true)
    ->sortBy(['c.sortOrder', 'c.name'])
    ->fromPOST();

$records = $gateway->queryCriteria($criteria);

$table = DataTable::createPaginated('ratCriteria', $criteria);
$table->setTitle(__('Ratification Criteria'));
$table->addMetaData('blankSlate', __('No ratification criteria defined yet. Add criteria to define the requirements for academic record ratification.'));

if (isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/ratification_settings.php')) {
    $table->addHeaderAction('add', __('Add Criteria'))
        ->setURL('/modules/Admissions Pipeline/ratification_settings_add.php')
        ->displayLabel();
}

$table->addColumn('name', __('Name'));
$table->addColumn('description', __('Description'))
    ->format(fn($row) => !empty($row['description']) ? mb_substr($row['description'], 0, 80) . (mb_strlen($row['description']) > 80 ? '...' : '') : '');
$table->addColumn('programme', __('Programme'))
    ->format(fn($row) => !empty($row['programme']) ? htmlspecialchars($row['programme']) : '<span class="text-gray-400">' . __('All') . '</span>');
$table->addColumn('isRequired', __('Required'));
$table->addColumn('active', __('Active'));
$table->addColumn('sortOrder', __('Order'));

echo $table->render($records);
