<?php
use Gibbon\Forms\Form;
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
    ->add(__('Delete Window'));

$form = Form::create('deleteWindow', $session->get('absoluteURL') . '/modules/Student Dashboard/elective_windows_deleteProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('studentDashboardCourseSelectionWindowID', $windowID);

$form->addRow()->addContent('<p>' . __('Are you sure you want to delete this selection window?') . '</p>');
$form->addRow()->addContent('<p><strong>' . htmlspecialchars($window['programme']) . ' — ' . htmlspecialchars($window['termName']) . '</strong></p>');
$form->addRow()->addContent('<p class="text-red-600">' . __('This will also delete all student selections for this window.') . '</p>');

$row = $form->addRow();
    $row->addSubmit(__('Delete'));

echo $form->getOutput();
