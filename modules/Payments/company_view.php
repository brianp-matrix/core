<?php
use Gibbon\Forms\Form;
use Gibbon\Tables\DataTable;
use Gibbon\Services\Format;
use Gibbon\Module\Payments\Domain\PaymentGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Payments/company_manage.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$companyID = $_GET['paymentCompanyID'] ?? '';
$gateway = $container->get(PaymentGateway::class);
$company = $gateway->getCompanyByID($companyID);
if (empty($company)) { $page->addError(__('Record not found.')); return; }

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');

$page->breadcrumbs->add(__('Manage Companies'), 'company_manage.php')
    ->add(htmlspecialchars($company['name']));

$page->return->addReturns([
    'success0' => __('Action completed successfully.'),
    'success1' => __('Portal link regenerated.'),
]);

// ---- Company Header ----

echo '<div class="mb-4 p-4 bg-blue-50 border border-blue-200 rounded text-sm">';
echo '<div class="flex justify-between items-start">';
echo '<div>';
echo '<h3 class="mt-0">' . htmlspecialchars($company['name']) . '</h3>';
if (!empty($company['contactName'])) echo '<p>' . __('Contact') . ': ' . htmlspecialchars($company['contactName']) . '</p>';
echo '<p>' . __('Email') . ': ' . htmlspecialchars($company['email']) . '</p>';
if (!empty($company['phone'])) echo '<p>' . __('Phone') . ': ' . htmlspecialchars($company['phone']) . '</p>';
echo '</div>';
echo '<div class="text-right">';
echo '<a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Payments/company_manage_edit.php&paymentCompanyID=' . $companyID . '" class="text-blue-600 text-xs">' . __('Edit Details') . '</a>';
echo '</div>';
echo '</div>';
echo '</div>';

// ---- Portal Link ----

if (!empty($company['accessID']) && !empty($company['accessToken'])) {
    $portalURL = $session->get('absoluteURL') . '/modules/Payments/company_portal.php?accessID=' . urlencode($company['accessID']) . '&token=' . urlencode($company['accessToken']);
    echo '<div class="mb-4 p-3 bg-gray-50 border rounded text-sm">';
    echo '<p class="font-semibold mb-1">' . __('Company Portal Link') . '</p>';
    echo '<p class="text-xs break-all mb-2"><a href="' . htmlspecialchars($portalURL) . '" target="_blank" class="text-blue-600">' . htmlspecialchars($portalURL) . '</a></p>';
    echo '<p class="text-xs text-gray-500">' . __('Share this link with the company contact so they can view and pay student fees.') . '</p>';
    echo '</div>';
}

// ---- Summary Tiles ----

$summary = $gateway->getCompanyPaymentSummary($companyID, $gibbonSchoolYearID);
$totalFees = (float) ($summary['totalFees'] ?? 0);
$totalPaid = (float) ($summary['totalPaid'] ?? 0);
$outstanding = $totalFees - $totalPaid;
$outColor = $outstanding > 0 ? '#DC2626' : '#059669';

echo '<div class="flex gap-4 mb-4">';
echo '<div class="p-3 bg-white rounded border text-center flex-1"><p class="text-xs text-gray-500 uppercase">' . __('Students') . '</p><p class="text-lg font-bold">' . (int) ($summary['studentCount'] ?? 0) . '</p></div>';
echo '<div class="p-3 bg-white rounded border text-center flex-1"><p class="text-xs text-gray-500 uppercase">' . __('Total Fees') . '</p><p class="text-lg font-bold">EUR ' . number_format($totalFees, 2) . '</p></div>';
echo '<div class="p-3 bg-white rounded border text-center flex-1"><p class="text-xs text-gray-500 uppercase">' . __('Paid') . '</p><p class="text-lg font-bold text-green-600">EUR ' . number_format($totalPaid, 2) . '</p></div>';
echo '<div class="p-3 bg-white rounded border text-center flex-1"><p class="text-xs text-gray-500 uppercase">' . __('Outstanding') . '</p><p class="text-lg font-bold" style="color:' . $outColor . '">EUR ' . number_format($outstanding, 2) . '</p></div>';
echo '</div>';

// ---- Students Table ----

$students = $gateway->getCompanyStudents($companyID, $gibbonSchoolYearID);

echo '<h3>' . __('Students') . '</h3>';

if (!empty($students)) {
    $statusColors = ['Paid' => '#059669', 'Partial' => '#D97706', 'Unpaid' => '#DC2626'];

    echo '<table class="w-full text-sm mb-4">';
    echo '<thead><tr class="border-b bg-gray-50">';
    echo '<th class="p-2 text-left">' . __('Student') . '</th>';
    echo '<th class="p-2 text-left">' . __('Programme') . '</th>';
    echo '<th class="p-2 text-right">' . __('Fee') . '</th>';
    echo '<th class="p-2 text-right">' . __('Paid') . '</th>';
    echo '<th class="p-2 text-right">' . __('Outstanding') . '</th>';
    echo '<th class="p-2 text-left">' . __('Status') . '</th>';
    echo '<th class="p-2"></th>';
    echo '</tr></thead><tbody>';

    foreach ($students as $s) {
        $fee = (float) ($s['feeAmount'] ?? 0);
        $paid = (float) ($s['totalPaid'] ?? 0);
        $out = $fee - $paid;
        $status = $fee == 0 ? 'No Fee' : ($paid >= $fee ? 'Paid' : ($paid > 0 ? 'Partial' : 'Unpaid'));
        $c = $statusColors[$status] ?? '#6B7280';
        $currency = $s['currency'] ?? 'EUR';

        echo '<tr class="border-b">';
        echo '<td class="p-2"><a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Payments/payment_student.php&gibbonPersonID=' . $s['gibbonPersonID'] . '" class="text-blue-600 font-semibold">' . Format::name('', $s['preferredName'], $s['surname'], 'Student') . '</a></td>';
        echo '<td class="p-2">' . htmlspecialchars($s['programme'] ?? '-') . '</td>';
        echo '<td class="p-2 text-right">' . ($fee > 0 ? $currency . ' ' . number_format($fee, 2) : '-') . '</td>';
        echo '<td class="p-2 text-right">' . ($paid > 0 ? $currency . ' ' . number_format($paid, 2) : '-') . '</td>';
        echo '<td class="p-2 text-right">' . ($out > 0 ? $currency . ' ' . number_format($out, 2) : '-') . '</td>';
        echo '<td class="p-2"><span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:500;background:' . $c . '20;color:' . $c . ';border:1px solid ' . $c . '40">' . __($status) . '</span></td>';
        echo '<td class="p-2"><a href="' . $session->get('absoluteURL') . '/modules/Payments/company_student_removeProcess.php?paymentCompanyStudentID=' . $s['paymentCompanyStudentID'] . '&paymentCompanyID=' . $companyID . '" class="text-red-600 text-xs" onclick="return confirm(\'' . __('Are you sure?') . '\')">' . __('Remove') . '</a></td>';
        echo '</tr>';
    }

    echo '</tbody></table>';
} else {
    echo '<p class="text-gray-500 mb-4">' . __('No students assigned to this company yet.') . '</p>';
}

// ---- Add Student Form ----

$form = Form::create('addStudent', $session->get('absoluteURL') . '/modules/Payments/company_student_addProcess.php');
$form->setTitle(__('Add Student'));
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('paymentCompanyID', $companyID);

$studentList = $pdo->select(
    "SELECT p.gibbonPersonID AS value,
            CONCAT(p.surname, ', ', p.preferredName, ' (', p.studentID, ')') AS name
     FROM gibbonPerson p
     JOIN gibbonRole r ON FIND_IN_SET(r.gibbonRoleID, p.gibbonRoleIDAll)
     WHERE r.category = 'Student' AND p.status = 'Full'
     ORDER BY p.surname, p.preferredName"
)->fetchAll(\PDO::FETCH_KEY_PAIR);

$row = $form->addRow();
    $row->addLabel('gibbonPersonID', __('Student'));
    $row->addSelect('gibbonPersonID')->fromArray($studentList)->required()->placeholder();

$row = $form->addRow();
    $row->addLabel('notes', __('Notes'));
    $row->addTextField('notes')->maxLength(255);

$row = $form->addRow();
    $row->addSubmit(__('Add Student'));

echo $form->getOutput();
