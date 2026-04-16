<?php
/*
Admissions Pipeline — board_criteria.php
Admin: manage scoring rubric criteria for the board review system.
*/

use Gibbon\Services\Format;
use Gibbon\Tables\DataTable;
use Gibbon\Domain\QueryCriteria;
use Gibbon\Module\AdmissionsPipeline\Domain\ScoringGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/board_criteria.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Board Review'), 'board_review.php')
                  ->add(__('Scoring Criteria'));

$page->return->addReturns([
    'success0' => __('Criteria saved successfully.'),
    'success1' => __('Criteria deleted successfully.'),
    'error2'   => __('Failed to save criteria — please try again.'),
    'error3'   => __('Criteria not found.'),
]);

$scoringGateway = $container->get(ScoringGateway::class);

$criteria = $scoringGateway->newQueryCriteria(true)
    ->sortBy(['sc.sortOrder', 'sc.name'])
    ->fromPOST();

$records = $scoringGateway->queryCriteria($criteria);

$table = DataTable::createPaginated('boardCriteria', $criteria);
$table->setTitle(__('Scoring Criteria'));
$table->addMetaData('blankSlate', __('No scoring criteria defined yet. Add criteria to build the board review rubric.'));

$table->addHeaderAction('add', __('Add Criteria'))
    ->setURL('/modules/Admissions Pipeline/board_criteria_add.php')
    ->displayLabel();

$table->addColumn('name', __('Name'));

$table->addColumn('description', __('Description'))
    ->format(function ($row) {
        if (empty($row['description'])) return '';
        $text = htmlspecialchars($row['description']);
        return mb_strlen($row['description']) > 80
            ? mb_substr($text, 0, 80) . '…'
            : $text;
    });

$table->addColumn('maxScore', __('Max Score'));

$table->addColumn('weight', __('Weight'))
    ->format(fn($row) => number_format($row['weight'], 2));

$table->addColumn('programme', __('Programme'))
    ->format(fn($row) => !empty($row['programme'])
        ? htmlspecialchars($row['programme'])
        : '<span class="text-gray-400">' . __('All') . '</span>');

$table->addColumn('sortOrder', __('Order'));

$table->addColumn('active', __('Active'))
    ->format(function ($row) {
        $colour = $row['active'] === 'Y' ? '#059669' : '#9CA3AF';
        $label  = $row['active'] === 'Y' ? __('Yes') : __('No');
        return '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500;background:' . $colour . '20;color:' . $colour . ';border:1px solid ' . $colour . '40">' . $label . '</span>';
    });

$table->addActionColumn()
    ->addParam('admissionsPipelineScoringCriteriaID')
    ->format(function ($row, $actions) {
        $actions->addAction('edit', __('Edit'))
            ->setURL('/modules/Admissions Pipeline/board_criteria_edit.php');
        $actions->addAction('delete', __('Delete'))
            ->setURL('/modules/Admissions Pipeline/board_criteria_delete.php');
    });

echo $table->render($records);
