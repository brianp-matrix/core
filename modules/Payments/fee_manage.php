<?php
use Gibbon\Tables\DataTable;
use Gibbon\Services\Format;
use Gibbon\Module\Payments\Domain\PaymentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Payments/fee_manage.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Programme Fees'));

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$gateway = $container->get(PaymentGateway::class);

$criteria = $gateway->newQueryCriteria(true)
    ->sortBy(['f.programme'])
    ->fromPOST();

$fees = $gateway->queryFees($criteria, $gibbonSchoolYearID);

$table = DataTable::createPaginated('programmeFees', $criteria);
$table->setTitle(__('Programme Fees'));

$table->addHeaderAction('add', __('Add'))
    ->setURL('/modules/Payments/fee_manage_add.php')
    ->displayLabel();

$table->addColumn('programme', __('Programme'));
$table->addColumn('name', __('Plan Name'));
$table->addColumn('feeAmount', __('Fee'))
    ->format(function ($row) {
        return $row['currency'] . ' ' . number_format($row['feeAmount'], 2);
    });
$table->addColumn('description', __('Description'));
$table->addColumn('active', __('Active'))->format(Format::using('yesNo', 'active'));

$table->addActionColumn()
    ->addParam('paymentProgrammeFeeID')
    ->format(function ($row, $actions) {
        $actions->addAction('edit', __('Edit'))
            ->setURL('/modules/Payments/fee_manage_edit.php');
        $actions->addAction('delete', __('Delete'))
            ->setURL('/modules/Payments/fee_manage_delete.php');
    });

echo $table->render($fees);
