<?php
/*
Admissions Pipeline — interest_forms.php
Admin list of interest forms (gibbonForm records with type='Interest').
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Tables\DataTable;
use Gibbon\Domain\Forms\FormGateway;

if (!isModuleAccessible($guid, $connection2)) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Manage Interest Forms'));

$formGateway = $container->get(FormGateway::class);

// Query all Interest-type forms
$forms = $pdo->select(
    "SELECT gibbonFormID, name, description, active, public, config,
            (SELECT COUNT(*) FROM gibbonFormSubmission fs WHERE fs.gibbonFormID = f.gibbonFormID) AS submissions
     FROM gibbonForm f
     WHERE f.type = 'Interest'
     ORDER BY f.name"
)->fetchAll();

$table = DataTable::create('interestForms');
$table->setTitle(__('Interest Forms'));

if (isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/interest_forms.php')) {
    $table->addHeaderAction('add', __('Add Interest Form'))
        ->setURL('/modules/Admissions Pipeline/interest_forms_add.php')
        ->displayLabel();
}

$table->addColumn('name', __('Name'));

$table->addColumn('programme', __('Programme'))
    ->format(function ($row) {
        $config = json_decode($row['config'] ?? '{}', true);
        return htmlspecialchars($config['programme'] ?? __('All'));
    });

$table->addColumn('active', __('Active'))
    ->format(function ($row) {
        $colour = $row['active'] === 'Y' ? '#059669' : '#6B7280';
        return '<span style="color:' . $colour . '">' . ($row['active'] === 'Y' ? __('Yes') : __('No')) . '</span>';
    });

$table->addColumn('public', __('Public'))
    ->format(function ($row) {
        return $row['public'] === 'Y' ? __('Yes') : __('No');
    });

$table->addColumn('submissions', __('Submissions'));

$table->addColumn('publicURL', __('Public URL'))
    ->format(function ($row) use ($session) {
        $url = $session->get('absoluteURL') . '/modules/' . rawurlencode('Admissions Pipeline') . '/interest_form_public.php?gibbonFormID=' . $row['gibbonFormID'];
        return '<a href="' . htmlspecialchars($url) . '" target="_blank" class="text-xs underline">' . __('Open') . '</a>';
    });

$table->addActionColumn()
    ->addParam('gibbonFormID')
    ->format(function ($row, $actions) {
        $actions->addAction('edit', __('Edit'))
            ->setURL('/modules/Admissions Pipeline/interest_forms_edit.php');
        $actions->addAction('delete', __('Delete'))
            ->setURL('/modules/Admissions Pipeline/interest_forms_delete.php');
    });

echo $table->render(new \Gibbon\Domain\DataSet($forms));
