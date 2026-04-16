<?php
use Gibbon\Tables\DataTable;
use Gibbon\Services\Format;
use Gibbon\Module\Payments\Domain\PaymentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Payments/company_manage.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Manage Companies'));

$gateway = $container->get(PaymentGateway::class);

$criteria = $gateway->newQueryCriteria(true)
    ->sortBy(['c.name'])
    ->fromPOST();

$companies = $gateway->queryCompanies($criteria);

$table = DataTable::createPaginated('companies', $criteria);
$table->setTitle(__('Companies'));

$table->addHeaderAction('add', __('Add'))
    ->setURL('/modules/Payments/company_manage_add.php')
    ->displayLabel();

$table->addColumn('name', __('Company Name'));
$table->addColumn('contactName', __('Contact'));
$table->addColumn('email', __('Email'));
$table->addColumn('phone', __('Phone'));
$table->addColumn('studentCount', __('Students'));
$table->addColumn('active', __('Active'))->format(Format::using('yesNo', 'active'));

$table->addActionColumn()
    ->addParam('paymentCompanyID')
    ->format(function ($row, $actions) {
        $actions->addAction('view', __('View'))
            ->setURL('/modules/Payments/company_view.php');
        $actions->addAction('edit', __('Edit'))
            ->setURL('/modules/Payments/company_manage_edit.php');
        $actions->addAction('delete', __('Delete'))
            ->setURL('/modules/Payments/company_manage_delete.php');
    });

echo $table->render($companies);
