<?php
use Gibbon\Tables\DataTable;
use Gibbon\Services\Format;
use Gibbon\Module\Payments\Domain\PaymentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Payments/plan_manage.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$page->breadcrumbs->add(__('Payment Plans'));

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$gateway = $container->get(PaymentGateway::class);

$criteria = $gateway->newQueryCriteria(true)
    ->sortBy(['f.programme', 's.sortOrder'])
    ->fromPOST();

$stages = $gateway->queryStages($criteria, $gibbonSchoolYearID);

$table = DataTable::createPaginated('paymentPlans', $criteria);
$table->setTitle(__('Payment Plan Stages'));

$table->addColumn('programme', __('Programme'));
$table->addColumn('planName', __('Plan'));
$table->addColumn('name', __('Stage'));
$table->addColumn('percentAmount', __('Percent'))->format(function ($row) { return $row['percentAmount'] . '%'; });
$table->addColumn('amount', __('Amount'))->format(function ($row) {
    if ($row['fixedAmount']) return $row['currency'] . ' ' . number_format($row['fixedAmount'], 2);
    return $row['currency'] . ' ' . number_format($row['feeAmount'] * $row['percentAmount'] / 100, 2);
});
$table->addColumn('dueTrigger', __('Due Trigger'));
$table->addColumn('dueDate', __('Due Date'))->format(function ($row) { return $row['dueDate'] ? Format::date($row['dueDate']) : '—'; });

$table->addActionColumn()
    ->addParam('paymentPlanStageID')
    ->addParam('paymentProgrammeFeeID')
    ->format(function ($row, $actions) {
        $actions->addAction('edit', __('Edit'))
            ->setURL('/modules/Payments/plan_manage_edit.php');
        $actions->addAction('delete', __('Delete'))
            ->setURL('/modules/Payments/plan_manage_delete.php');
    });

echo $table->render($stages);
