<?php
use Gibbon\Module\AcademicLibrary\Domain\ResourceGateway;

require_once '../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/AcademicLibrary/library_manage.php';
if (!isActionAccessible($guid, $connection2, '/modules/AcademicLibrary/library_manage.php')) {
    header("Location: {$URL}&return=error0"); exit;
}

$gateway = $container->get(ResourceGateway::class);

// Handle file upload
$localFilePath = null;
if (!empty($_FILES['localFile']['name']) && $_FILES['localFile']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = $session->get('absolutePath') . '/uploads/academic-library/';
    if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);

    $ext = strtolower(pathinfo($_FILES['localFile']['name'], PATHINFO_EXTENSION));
    if ($ext !== 'pdf') {
        header("Location: {$URL}&return=error1"); exit;
    }

    $filename = 'resource_' . time() . '_' . bin2hex(random_bytes(4)) . '.pdf';
    if (move_uploaded_file($_FILES['localFile']['tmp_name'], $uploadDir . $filename)) {
        $localFilePath = 'uploads/academic-library/' . $filename;
    }
}

$doi = trim($_POST['doi'] ?? '');
$oaURL = trim($_POST['oaURL'] ?? '');

$data = [
    'title'                 => trim($_POST['title'] ?? ''),
    'authors'               => trim($_POST['authors'] ?? ''),
    'journal'               => trim($_POST['journal'] ?? ''),
    'year'                  => !empty($_POST['year']) ? (int) $_POST['year'] : null,
    'abstract'              => trim($_POST['abstract'] ?? ''),
    'doi'                   => $doi ?: null,
    'doiURL'                => $doi ? 'https://doi.org/' . $doi : (trim($_POST['doiURL'] ?? '') ?: null),
    'oaURL'                 => $oaURL ?: null,
    'localFilePath'         => $localFilePath,
    'resourceType'          => $_POST['resourceType'] ?? 'Journal Article',
    'subjectArea'           => trim($_POST['subjectArea'] ?? ''),
    'courseTag'              => trim($_POST['courseTag'] ?? ''),
    'yearLevelTag'          => trim($_POST['yearLevelTag'] ?? ''),
    'keywords'              => trim($_POST['keywords'] ?? ''),
    'publisher'             => trim($_POST['publisher'] ?? ''),
    'volume'                => trim($_POST['volume'] ?? ''),
    'issue'                 => trim($_POST['issue'] ?? ''),
    'pages'                 => trim($_POST['pages'] ?? ''),
    'isOA'                  => (!empty($oaURL) || !empty($localFilePath)) ? 'Y' : 'N',
    'active'                => 'Y',
    'gibbonPersonIDCreated' => $session->get('gibbonPersonID'),
];

if (empty($data['title'])) {
    header("Location: {$URL}&return=error1"); exit;
}

$id = $gateway->insertResource($data);
header("Location: {$URL}&return=" . ($id ? 'success0' : 'error2'));
exit;
