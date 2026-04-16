<?php
/*
Student Dashboard module — comms_log.php
Full communication history for a student, with search, filtering, and log form.
*/

use Gibbon\Forms\Form;
use Gibbon\Forms\DatabaseFormFactory;
use Gibbon\Tables\DataTable;
use Gibbon\Services\Format;
use Gibbon\Module\StudentDashboard\Domain\CommunicationGateway;
use Gibbon\Module\StudentDashboard\Domain\StudentSummaryGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Student Dashboard/comms_log.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$gibbonPersonID = $_GET['gibbonPersonID'] ?? '';

// ---- If no student, show search ----
if (empty($gibbonPersonID)) {
    $page->breadcrumbs->add(__('Communication Log'));

    $summaryGateway = $container->get(StudentSummaryGateway::class);
    $search = $_GET['search'] ?? '';

    $form = Form::create('searchForm', $session->get('absoluteURL') . '/index.php', 'get');
    $form->setFactory(DatabaseFormFactory::create($pdo));
    $form->setClass('noIntBorder w-full');
    $form->setTitle(__('Find Student'));

    $form->addHiddenValue('q', '/modules/Student Dashboard/comms_log.php');

    $row = $form->addRow();
        $row->addLabel('search', __('Search'))->description(__('Name, student ID, or email'));
        $row->addTextField('search')->setValue($search);

    $row = $form->addRow();
        $row->addSearchSubmit($session, __('Clear Search'));

    echo $form->getOutput();

    $gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
    $criteria = $summaryGateway->newQueryCriteria(true)
        ->searchBy($summaryGateway->getSearchableColumns(), $search)
        ->sortBy(['p.surname', 'p.preferredName'])
        ->fromPOST();

    $students = $summaryGateway->queryStudents($criteria, $gibbonSchoolYearID);

    $table = DataTable::createPaginated('commsStudentList', $criteria);
    $table->setTitle(__('Students'));

    $table->addColumn('student', __('Student'))
        ->sortable(['p.surname', 'p.preferredName'])
        ->format(function ($student) {
            return Format::name('', $student['preferredName'], $student['surname'], 'Student', true);
        });
    $table->addColumn('yearGroupName', __('Year Group'));
    $table->addColumn('formGroupName', __('Form Group'));

    $table->addActionColumn()
        ->addParam('gibbonPersonID')
        ->format(function ($student, $actions) {
            $actions->addAction('view', __('View Communications'))
                ->setURL('/modules/Student Dashboard/comms_log.php');
        });

    echo $table->render($students);
    return;
}

// ---- Communication log for a specific student ----

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$summaryGateway     = $container->get(StudentSummaryGateway::class);
$commsGateway       = $container->get(CommunicationGateway::class);

$student = $summaryGateway->getStudentSummary($gibbonPersonID, $gibbonSchoolYearID);

if (empty($student)) {
    $page->addError(__('Student not found.'));
    return;
}

$page->breadcrumbs
    ->add(__('Communication Log'), 'comms_log.php')
    ->add(Format::name('', $student['preferredName'], $student['surname'], 'Student'));

$page->return->addReturns([
    'success0' => __('Communication logged successfully.'),
    'error5'   => __('Communication could not be logged.'),
]);

// Link back to dashboard
echo '<div class="mb-4">';
echo '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Student Dashboard/dashboard_view.php&gibbonPersonID=' . $gibbonPersonID . '" class="button">' . __('Back to Dashboard') . '</a>';
echo '</div>';

// ---- Log communication form ----

$logForm = Form::create('logComms', $session->get('absoluteURL') . '/modules/Student Dashboard/comms_addProcess.php');
$logForm->setTitle(__('Log Communication'));
$logForm->addHiddenValue('address', $session->get('address'));
$logForm->addHiddenValue('gibbonPersonID', $gibbonPersonID);

$row = $logForm->addRow();
    $row->addLabel('direction', __('Direction'));
    $row->addSelect('direction')->fromArray([
        'Outbound' => __('Outbound (sent)'),
        'Inbound'  => __('Inbound (received)'),
    ])->required()->selected('Outbound');

$row = $logForm->addRow();
    $row->addLabel('channel', __('Channel'));
    $row->addSelect('channel')->fromArray([
        'Email'     => __('Email'),
        'SMS'       => __('SMS'),
        'Phone'     => __('Phone'),
        'In Person' => __('In Person'),
        'Other'     => __('Other'),
    ])->required()->selected('Email');

$row = $logForm->addRow();
    $row->addLabel('subject', __('Subject'));
    $row->addTextField('subject')->maxLength(255)->required();

$row = $logForm->addRow();
    $row->addLabel('body', __('Details'));
    $row->addTextArea('body')->setRows(4);

$row = $logForm->addRow();
    $row->addLabel('recipientEmail', __('Recipient Email'))->description(__('Optional'));
    $row->addEmail('recipientEmail');

$row = $logForm->addRow();
    $row->addSubmit(__('Log Communication'));

echo $logForm->getOutput();

// ---- Communication history table ----

$criteria = $commsGateway->newQueryCriteria(true)
    ->sortBy(['c.timestamp'], 'DESC')
    ->fromPOST();

$communications = $commsGateway->queryCommunications($criteria, $gibbonPersonID);

$table = DataTable::createPaginated('commsLog', $criteria);
$table->setTitle(__('Communication History'));

$table->addMetaData('filterOptions', [
    'direction:Outbound' => __('Direction') . ': ' . __('Outbound'),
    'direction:Inbound'  => __('Direction') . ': ' . __('Inbound'),
    'channel:Email'      => __('Channel') . ': ' . __('Email'),
    'channel:Phone'      => __('Channel') . ': ' . __('Phone'),
    'channel:SMS'        => __('Channel') . ': ' . __('SMS'),
    'channel:In Person'  => __('Channel') . ': ' . __('In Person'),
]);

$table->addColumn('timestamp', __('Date'))
    ->format(function ($row) {
        return Format::dateTimeReadable($row['timestamp']);
    });

$table->addColumn('direction', __('Direction'))
    ->format(function ($row) {
        $icon = ($row['direction'] === 'Inbound') ? '&#128229;' : '&#128228;';
        return $icon . ' ' . __($row['direction']);
    });

$table->addColumn('channel', __('Channel'));

$table->addColumn('subject', __('Subject'))
    ->format(function ($row) {
        return Format::bold(htmlspecialchars($row['subject']));
    });

$table->addColumn('senderName', __('Staff'));

$table->addColumn('body', __('Details'))
    ->format(function ($row) {
        if (empty($row['body'])) return '';
        return Format::truncate(htmlspecialchars($row['body']), 80);
    });

// Also pull in Gibbon Messenger history for this student
$messengerLogs = $pdo->select(
    "SELECT m.gibbonMessengerID, m.subject, m.body, m.timestamp,
            mr.contactType AS channel,
            CONCAT(sender.preferredName, ' ', sender.surname) AS senderName
     FROM gibbonMessengerReceipt AS mr
     JOIN gibbonMessenger AS m ON m.gibbonMessengerID = mr.gibbonMessengerID
     LEFT JOIN gibbonPerson AS sender ON sender.gibbonPersonID = m.gibbonPersonID
     WHERE mr.gibbonPersonID = :gibbonPersonID
     ORDER BY m.timestamp DESC LIMIT 50",
    ['gibbonPersonID' => $gibbonPersonID]
)->fetchAll();

echo $table->render($communications);

// ---- Gibbon Messenger History ----

if (!empty($messengerLogs)) {
    echo '<h3 class="text-base font-semibold mt-6 mb-3">' . __('Gibbon Messenger History') . '</h3>';
    echo '<div class="space-y-2">';
    foreach ($messengerLogs as $msg) {
        echo '<div class="flex gap-3 p-3 rounded border border-gray-200 bg-gray-50">';
        echo '<div class="text-lg leading-none mt-0.5">&#9993;</div>';
        echo '<div class="flex-1">';
        echo '<p class="text-sm font-semibold">' . htmlspecialchars($msg['subject'] ?? __('No subject')) . '</p>';
        if (!empty($msg['body'])) {
            echo '<p class="text-sm mt-0.5 text-gray-600">' . Format::truncate(strip_tags($msg['body']), 120) . '</p>';
        }
        echo '<p class="text-xs text-gray-400 mt-1">';
        echo htmlspecialchars($msg['channel'] ?? 'Email');
        echo ' &bull; ' . htmlspecialchars($msg['senderName'] ?? '—');
        echo ' &bull; ' . Format::dateTimeReadable($msg['timestamp']);
        echo '</p>';
        echo '</div>';
        echo '</div>';
    }
    echo '</div>';
}
