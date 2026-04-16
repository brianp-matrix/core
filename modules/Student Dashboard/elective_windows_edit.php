<?php
use Gibbon\Forms\Form;
use Gibbon\Domain\System\SettingGateway;

use Gibbon\Module\StudentDashboard\Domain\CourseSelectionGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Student Dashboard/elective_windows.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$windowID = $_GET['studentDashboardCourseSelectionWindowID'] ?? '';
$gateway  = $container->get(CourseSelectionGateway::class);
$window   = $gateway->getWindowByID($windowID);

if (empty($window)) {
    $page->addError(__('Record not found.'));
    return;
}

$page->breadcrumbs
    ->add(__('Elective Selection Windows'), 'elective_windows.php')
    ->add(__('Edit Window'));

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$settingGateway = $container->get(SettingGateway::class);
$programmeOptions = array_combine($programmes = array_filter(array_map('trim', explode(',', $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: ''))), $programmes);

$terms = $pdo->select(
    "SELECT gibbonSchoolYearTermID AS value, name FROM gibbonSchoolYearTerm WHERE gibbonSchoolYearID = :y ORDER BY sequenceNumber",
    ['y' => $gibbonSchoolYearID]
)->fetchAll(\PDO::FETCH_KEY_PAIR);

$form = Form::create('editWindow', $session->get('absoluteURL') . '/modules/Student Dashboard/elective_windows_editProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('studentDashboardCourseSelectionWindowID', $windowID);

$row = $form->addRow();
    $row->addLabel('programme', __('Programme'));
    $row->addSelect('programme')->fromArray($programmeOptions)->required()->selected($window['programme']);

$row = $form->addRow();
    $row->addLabel('gibbonSchoolYearTermID', __('Term'));
    $row->addSelect('gibbonSchoolYearTermID')->fromArray($terms)->required()->selected($window['gibbonSchoolYearTermID']);

$row = $form->addRow();
    $row->addLabel('maxElectives', __('Max Electives'));
    $row->addNumber('maxElectives')->required()->minimum(1)->maximum(20)->setValue($window['maxElectives']);

$row = $form->addRow();
    $row->addLabel('ectsTarget', __('ECTS Target'))->description(__('Desired total ECTS credits from electives. Leave blank for no limit.'));
    $row->addNumber('ectsTarget')->minimum(0)->maximum(999)->decimalPlaces(1)->setValue($window['ectsTarget'] !== null ? (float) $window['ectsTarget'] : '');

$row = $form->addRow();
    $row->addLabel('dateOpen', __('Opens'));
    $row->addDate('dateOpen')->required()->setValue(date('d/m/Y', strtotime($window['dateOpen'])));

$row = $form->addRow();
    $row->addLabel('dateClose', __('Closes'));
    $row->addDate('dateClose')->required()->setValue(date('d/m/Y', strtotime($window['dateClose'])));

$row = $form->addRow();
    $row->addLabel('requiresApproval', __('Requires Approval'));
    $row->addYesNo('requiresApproval')->required()->selected($window['requiresApproval']);

$row = $form->addRow();
    $row->addLabel('active', __('Active'));
    $row->addYesNo('active')->required()->selected($window['active']);

$row = $form->addRow();
    $row->addSubmit();

echo $form->getOutput();
