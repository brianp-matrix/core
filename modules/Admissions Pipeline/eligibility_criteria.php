<?php
/*
Admissions Pipeline — eligibility_criteria.php
Admin CRUD list of eligibility criteria.
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Tables\DataTable;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Module\AdmissionsPipeline\Domain\EligibilityCriteriaGateway;

if (!isModuleAccessible($guid, $connection2)) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Manage Eligibility Criteria'));

$criteriaGateway = $container->get(EligibilityCriteriaGateway::class);

$criteria = $criteriaGateway->newQueryCriteria(true)
    ->sortBy('sortOrder', 'ASC')
    ->filterBy('active', $_GET['active'] ?? '')
    ->fromPOST();

$rows = $criteriaGateway->queryCriteria($criteria);

$table = DataTable::createPaginated('eligibilityCriteria', $criteria);
$table->setTitle(__('Eligibility Criteria'));

$table->addHeaderAction('add', __('Add Criterion'))
    ->setURL('/modules/Admissions Pipeline/eligibility_criteria_add.php')
    ->displayLabel();

$typeLabels = [
    'yes_no'        => __('Yes / No'),
    'numeric_min'   => __('Numeric (minimum)'),
    'numeric_max'   => __('Numeric (maximum)'),
    'numeric_range' => __('Numeric (range)'),
    'select_one'    => __('Select One'),
    'freetext'      => __('Free Text'),
];

$table->addColumn('name', __('Name'));

$table->addColumn('type', __('Type'))
    ->format(function ($row) use ($typeLabels) {
        return $typeLabels[$row['type']] ?? $row['type'];
    });

$table->addColumn('programme', __('Programme'))
    ->format(function ($row) {
        return $row['programme'] ?: __('All');
    });

$table->addColumn('isRequired', __('Required'))
    ->format(function ($row) {
        return $row['isRequired'] === 'Y' ? __('Yes') : __('No');
    });

$table->addColumn('active', __('Active'))
    ->format(function ($row) {
        $colour = $row['active'] === 'Y' ? '#059669' : '#6B7280';
        return '<span style="color:' . $colour . '">' . ($row['active'] === 'Y' ? __('Yes') : __('No')) . '</span>';
    });

$table->addActionColumn()
    ->addParam('admissionsPipelineEligibilityCriteriaID')
    ->format(function ($row, $actions) {
        $actions->addAction('edit', __('Edit'))
            ->setURL('/modules/Admissions Pipeline/eligibility_criteria_edit.php');
        $actions->addAction('delete', __('Delete'))
            ->setURL('/modules/Admissions Pipeline/eligibility_criteria_delete.php');
    });

echo $table->render($rows);
