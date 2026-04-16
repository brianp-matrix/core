<?php
use Gibbon\Module\AcademicLibrary\Domain\ResourceGateway;

require_once '../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/AcademicLibrary/library_manage.php';
if (!isActionAccessible($guid, $connection2, '/modules/AcademicLibrary/library_manage.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

$id = $_POST['academicLibraryResourceID'] ?? '';
$container->get(ResourceGateway::class)->deleteResource($id);

header("Location: {$URL}&return=success1");
exit;
