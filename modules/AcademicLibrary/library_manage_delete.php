<?php
use Gibbon\Forms\Form;
use Gibbon\Module\AcademicLibrary\Domain\ResourceGateway;

if (!isActionAccessible($guid, $connection2, '/modules/AcademicLibrary/library_manage.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$id = $_GET['academicLibraryResourceID'] ?? '';
$gateway = $container->get(ResourceGateway::class);
$resource = $gateway->getResourceByID($id);
if (empty($resource)) { $page->addError(__('Record not found.')); return; }

$page->breadcrumbs->add(__('Manage Resources'), 'library_manage.php')->add(__('Delete Resource'));

$form = Form::create('deleteResource', $session->get('absoluteURL') . '/modules/AcademicLibrary/library_manage_deleteProcess.php');
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('academicLibraryResourceID', $id);
$form->addRow()->addContent('<p>' . __('Are you sure you want to delete this resource?') . '</p>');
$form->addRow()->addContent('<p><strong>' . htmlspecialchars($resource['title']) . '</strong></p>');
$row = $form->addRow();
    $row->addSubmit(__('Delete'));

echo $form->getOutput();
