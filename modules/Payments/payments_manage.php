<?php
use Gibbon\Forms\Form;
use Gibbon\Forms\DatabaseFormFactory;
use Gibbon\Tables\DataTable;
use Gibbon\Services\Format;
use Gibbon\Module\Payments\Domain\PaymentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Payments/payments_manage.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$page->breadcrumbs->add(__('Manage Payments'));

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$gateway = $container->get(PaymentGateway::class);

// ---- Student Search ----

$search = $_GET['search'] ?? '';

$searchForm = Form::create('studentSearch', $session->get('absoluteURL') . '/index.php', 'get');
$searchForm->setFactory(DatabaseFormFactory::create($pdo));
$searchForm->setClass('noIntBorder w-full');
$searchForm->setTitle(__('Find Student'));

$searchForm->addHiddenValue('q', '/modules/Payments/payments_manage.php');

$row = $searchForm->addRow();
    $row->addLabel('search', __('Search'))->description(__('Student name, ID, or email'));
    $row->addTextField('search')->setValue($search);

$row = $searchForm->addRow();
    $row->addSearchSubmit($session, __('Clear Search'));

echo $searchForm->getOutput();

// If searching, show student results with link to payment page
if (!empty($search)) {
    $students = $pdo->select(
        "SELECT p.gibbonPersonID, p.preferredName, p.surname, p.studentID, p.email,
                yg.name AS yearGroupName, fg.name AS formGroupName
         FROM gibbonPerson AS p
         LEFT JOIN gibbonStudentEnrolment AS se ON se.gibbonPersonID = p.gibbonPersonID AND se.gibbonSchoolYearID = :yearID
         LEFT JOIN gibbonYearGroup AS yg ON yg.gibbonYearGroupID = se.gibbonYearGroupID
         LEFT JOIN gibbonFormGroup AS fg ON fg.gibbonFormGroupID = se.gibbonFormGroupID
         WHERE (p.preferredName LIKE :search OR p.surname LIKE :search OR p.studentID LIKE :search OR p.email LIKE :search)
           AND p.gibbonRoleIDPrimary = '003'
         ORDER BY p.surname, p.preferredName
         LIMIT 20",
        ['yearID' => $gibbonSchoolYearID, 'search' => '%' . $search . '%']
    )->fetchAll();

    if (!empty($students)) {
        echo '<h3>' . __('Students') . '</h3>';
        echo '<table class="w-full text-sm mb-6">';
        echo '<thead><tr class="border-b bg-gray-50"><th class="p-2 text-left">' . __('Student') . '</th><th class="p-2 text-left">' . __('ID') . '</th><th class="p-2 text-left">' . __('Year Group') . '</th><th class="p-2 text-left">' . __('Form Group') . '</th><th class="p-2"></th></tr></thead>';
        echo '<tbody>';
        foreach ($students as $s) {
            echo '<tr class="border-b">';
            echo '<td class="p-2 font-semibold">' . Format::name('', $s['preferredName'], $s['surname'], 'Student', true) . '</td>';
            echo '<td class="p-2">' . htmlspecialchars($s['studentID'] ?? '') . '</td>';
            echo '<td class="p-2">' . htmlspecialchars($s['yearGroupName'] ?? '—') . '</td>';
            echo '<td class="p-2">' . htmlspecialchars($s['formGroupName'] ?? '—') . '</td>';
            echo '<td class="p-2"><a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Payments/payment_student.php&gibbonPersonID=' . $s['gibbonPersonID'] . '" class="text-blue-600 text-xs font-semibold">' . __('View Payments') . '</a></td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
    } else {
        echo '<p class="text-gray-500 text-sm mb-6">' . __('No students found.') . '</p>';
    }
}

// ---- All Transactions ----

$criteria = $gateway->newQueryCriteria(true)
    ->sortBy(['t.timestampCreated'], 'DESC')
    ->fromPOST();

$transactions = $gateway->queryTransactions($criteria, $gibbonSchoolYearID);

$table = DataTable::createPaginated('paymentsList', $criteria);
$table->setTitle(__('Recent Transactions'));

$table->addMetaData('filterOptions', [
    'status:Pending'  => __('Status') . ': ' . __('Pending'),
    'status:Paid'     => __('Status') . ': ' . __('Paid'),
    'status:Failed'   => __('Status') . ': ' . __('Failed'),
    'status:Refunded' => __('Status') . ': ' . __('Refunded'),
]);

$table->addColumn('studentName', __('Student'));
$table->addColumn('companyName', __('Company'))
    ->format(function ($row) use ($session) {
        if (empty($row['companyName'])) return '';
        return '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Payments/company_view.php&paymentCompanyID=' . $row['companyID'] . '" class="text-blue-600 text-xs">' . htmlspecialchars($row['companyName']) . '</a>';
    });
$table->addColumn('programme', __('Programme'));
$table->addColumn('stageName', __('Stage'));
$table->addColumn('amount', __('Amount'))
    ->format(function ($row) {
        return $row['currency'] . ' ' . number_format($row['amount'], 2);
    });

$statusColors = [
    'Pending'    => '#D97706', 'Processing' => '#2563EB', 'Paid' => '#059669',
    'Failed'     => '#DC2626', 'Refunded'   => '#6B7280', 'Cancelled' => '#6B7280',
];

$table->addColumn('status', __('Status'))
    ->format(function ($row) use ($statusColors) {
        $c = $statusColors[$row['status']] ?? '#6B7280';
        return '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500;background:' . $c . '20;color:' . $c . ';border:1px solid ' . $c . '40">' . __($row['status']) . '</span>';
    });

$table->addColumn('method', __('Method'));
$table->addColumn('dueDate', __('Due'))
    ->format(function ($row) { return $row['dueDate'] ? Format::date($row['dueDate']) : '—'; });
$table->addColumn('timestampCreated', __('Date'))
    ->format(function ($row) { return Format::dateTimeReadable($row['timestampCreated']); });

$table->addActionColumn()
    ->addParam('gibbonPersonID')
    ->format(function ($row, $actions) {
        $actions->addAction('view', __('View Student'))
            ->setURL('/modules/Payments/payment_student.php');
    });

echo $table->render($transactions);
