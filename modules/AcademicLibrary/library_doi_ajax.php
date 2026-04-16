<?php
/*
AcademicLibrary — library_doi_ajax.php
AJAX: Fetch metadata from Crossref and OA status from Unpaywall given a DOI.
*/

require_once '../../gibbon.php';

header('Content-Type: application/json');

if (!isActionAccessible($guid, $connection2, '/modules/AcademicLibrary/library_manage.php')) {
    echo json_encode(['error' => 'Access denied']); exit;
}

$doi = trim($_GET['doi'] ?? '');
if (empty($doi)) {
    echo json_encode(['error' => 'No DOI provided']); exit;
}

// Clean DOI — remove URL prefix if pasted
$doi = preg_replace('#^https?://(dx\.)?doi\.org/#', '', $doi);

$result = [
    'doi'          => $doi,
    'doiURL'       => 'https://doi.org/' . $doi,
    'title'        => '',
    'authors'      => '',
    'journal'      => '',
    'year'         => '',
    'abstract'     => '',
    'publisher'    => '',
    'volume'       => '',
    'issue'        => '',
    'pages'        => '',
    'issn'         => '',
    'keywords'     => '',
    'oaURL'        => '',
    'isOA'         => 'N',
    'resourceType' => 'Journal Article',
];

// ---- Crossref ----
$crossrefURL = 'https://api.crossref.org/works/' . urlencode($doi);
$ch = curl_init($crossrefURL);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['User-Agent: GibbonAcademicLibrary/1.0 (mailto:admin@example.com)']);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200) {
    $data = json_decode($response, true);
    $msg  = $data['message'] ?? [];

    $result['title'] = is_array($msg['title'] ?? null) ? ($msg['title'][0] ?? '') : ($msg['title'] ?? '');

    // Authors
    $authors = [];
    foreach ($msg['author'] ?? [] as $a) {
        $name = trim(($a['given'] ?? '') . ' ' . ($a['family'] ?? ''));
        if ($name) $authors[] = $name;
    }
    $result['authors'] = implode(', ', $authors);

    // Journal
    $result['journal'] = is_array($msg['container-title'] ?? null) ? ($msg['container-title'][0] ?? '') : ($msg['container-title'] ?? '');

    // Year
    $dateParts = $msg['published-print']['date-parts'][0] ?? $msg['published-online']['date-parts'][0] ?? $msg['created']['date-parts'][0] ?? [];
    $result['year'] = $dateParts[0] ?? '';

    // Abstract
    $abstract = $msg['abstract'] ?? '';
    $result['abstract'] = strip_tags(html_entity_decode($abstract));

    // Other fields
    $result['publisher'] = $msg['publisher'] ?? '';
    $result['volume']    = $msg['volume'] ?? '';
    $result['issue']     = $msg['issue'] ?? '';
    $result['pages']     = $msg['page'] ?? '';

    $issns = $msg['ISSN'] ?? [];
    $result['issn'] = is_array($issns) ? ($issns[0] ?? '') : $issns;

    // Keywords / subjects
    $subjects = $msg['subject'] ?? [];
    $result['keywords'] = is_array($subjects) ? implode(', ', $subjects) : '';

    // Resource type mapping
    $typeMap = [
        'journal-article'     => 'Journal Article',
        'book-chapter'        => 'Book Chapter',
        'proceedings-article'  => 'Conference Paper',
        'report'              => 'Report',
        'dissertation'        => 'Thesis',
    ];
    $crType = $msg['type'] ?? '';
    $result['resourceType'] = $typeMap[$crType] ?? 'Journal Article';
} else {
    echo json_encode(['error' => 'DOI not found in Crossref (HTTP ' . $httpCode . ')']);
    exit;
}

// ---- Unpaywall ----
$settingGateway = $container->get(\Gibbon\Domain\System\SettingGateway::class);
$unpaywallEmail = $settingGateway->getSettingByScope('AcademicLibrary', 'unpaywallEmail');

if (!empty($unpaywallEmail)) {
    $unpaywallURL = 'https://api.unpaywall.org/v2/' . urlencode($doi) . '?email=' . urlencode($unpaywallEmail);
    $ch = curl_init($unpaywallURL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $upResponse = curl_exec($ch);
    $upCode     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($upCode === 200) {
        $upData = json_decode($upResponse, true);
        $result['isOA'] = ($upData['is_oa'] ?? false) ? 'Y' : 'N';

        // Best OA location
        $bestOA = $upData['best_oa_location'] ?? null;
        if ($bestOA && !empty($bestOA['url_for_pdf'])) {
            $result['oaURL'] = $bestOA['url_for_pdf'];
        } elseif ($bestOA && !empty($bestOA['url'])) {
            $result['oaURL'] = $bestOA['url'];
        }
    }
}

echo json_encode($result);
exit;
