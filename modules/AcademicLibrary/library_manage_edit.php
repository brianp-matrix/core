<?php
use Gibbon\Forms\Form;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\AcademicLibrary\Domain\ResourceGateway;

if (!isActionAccessible($guid, $connection2, '/modules/AcademicLibrary/library_manage.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$id = $_GET['academicLibraryResourceID'] ?? '';
$gateway = $container->get(ResourceGateway::class);
$resource = $gateway->getResourceByID($id);
if (empty($resource)) { $page->addError(__('Record not found.')); return; }

$page->breadcrumbs->add(__('Manage Resources'), 'library_manage.php')->add(__('Edit Resource'));

$settingGateway = $container->get(SettingGateway::class);
$subjectAreas = array_filter(array_map('trim', explode(',', $settingGateway->getSettingByScope('AcademicLibrary', 'subjectAreas') ?: '')));
$subjectOptions = array_combine($subjectAreas, $subjectAreas);

$form = Form::create('editResource', $session->get('absoluteURL') . '/modules/AcademicLibrary/library_manage_editProcess.php', 'post');
$form->setTitle(__('Edit Resource'));
$form->addHiddenValue('address', $session->get('address'));
$form->addHiddenValue('academicLibraryResourceID', $id);

$row = $form->addRow();
    $row->addLabel('title', __('Title'));
    $row->addTextField('title')->required()->maxLength(500)->setValue($resource['title']);

$row = $form->addRow();
    $row->addLabel('authors', __('Authors'));
    $row->addTextField('authors')->maxLength(500)->setValue($resource['authors']);

$row = $form->addRow();
    $row->addLabel('journal', __('Journal'));
    $row->addTextField('journal')->maxLength(255)->setValue($resource['journal']);

$row = $form->addRow();
    $row->addLabel('year', __('Year'));
    $row->addNumber('year')->minimum(1900)->maximum(2100)->setValue($resource['year']);

$row = $form->addRow();
    $row->addLabel('abstract', __('Abstract'));
    $row->addTextArea('abstract')->setRows(4)->setValue($resource['abstract']);

$row = $form->addRow();
    $row->addLabel('doi', __('DOI'));
    $row->addTextField('doi')->maxLength(255)->setValue($resource['doi']);

$row = $form->addRow();
    $row->addLabel('doiURL', __('Publisher URL'));
    $row->addURL('doiURL')->setValue($resource['doiURL']);

$row = $form->addRow();
    $row->addLabel('oaURL', __('Open Access PDF URL'));
    $row->addURL('oaURL')->setValue($resource['oaURL']);

if (!empty($resource['localFilePath'])) {
    $row = $form->addRow();
    $row->addLabel('currentFile', __('Current PDF'));
    $row->addContent('<a href="' . $session->get('absoluteURL') . '/' . htmlspecialchars($resource['localFilePath']) . '" target="_blank" class="text-blue-600">' . __('View current file') . '</a>');
}

$row = $form->addRow();
    $row->addLabel('localFile', __('Replace PDF'));
    $row->addFileUpload('localFile')->accepts('.pdf');

$row = $form->addRow();
    $row->addLabel('resourceType', __('Resource Type'));
    $row->addSelect('resourceType')->fromArray([
        'Journal Article' => 'Journal Article', 'Book Chapter' => 'Book Chapter',
        'Conference Paper' => 'Conference Paper', 'Report' => 'Report',
        'Thesis' => 'Thesis', 'Internal Document' => 'Internal Document', 'Other' => 'Other',
    ])->required()->selected($resource['resourceType']);

$row = $form->addRow();
    $row->addLabel('subjectArea', __('Subject Area'));
    $row->addSelect('subjectArea')->fromArray($subjectOptions)->placeholder()->selected($resource['subjectArea']);

$row = $form->addRow();
    $row->addLabel('courseTag', __('Course Tags'));
    $row->addTextField('courseTag')->maxLength(255)->setValue($resource['courseTag']);

$row = $form->addRow();
    $row->addLabel('yearLevelTag', __('Year Level Tags'));
    $row->addTextField('yearLevelTag')->maxLength(255)->setValue($resource['yearLevelTag']);

$row = $form->addRow();
    $row->addLabel('keywords', __('Keywords'));
    $row->addTextField('keywords')->maxLength(500)->setValue($resource['keywords']);

$row = $form->addRow();
    $row->addLabel('publisher', __('Publisher'));
    $row->addTextField('publisher')->maxLength(255)->setValue($resource['publisher']);

$row = $form->addRow();
    $row->addLabel('volume', __('Volume'));
    $row->addTextField('volume')->maxLength(30)->setValue($resource['volume']);

$row = $form->addRow();
    $row->addLabel('issue', __('Issue'));
    $row->addTextField('issue')->maxLength(30)->setValue($resource['issue']);

$row = $form->addRow();
    $row->addLabel('pages', __('Pages'));
    $row->addTextField('pages')->maxLength(50)->setValue($resource['pages']);

$row = $form->addRow();
    $row->addLabel('active', __('Active'));
    $row->addYesNo('active')->required()->selected($resource['active']);

$row = $form->addRow();
    $row->addSubmit();

echo $form->getOutput();
