<?php
/*
AcademicLibrary — populate_library.php
One-time script to populate the library with academic resources from Crossref + Unpaywall.
Run via CLI: ddev exec "php modules/AcademicLibrary/populate_library.php"
*/

require_once __DIR__ . '/../../gibbon.php';

$unpaywallEmail = $container->get(\Gibbon\Domain\System\SettingGateway::class)
    ->getSettingByScope('AcademicLibrary', 'unpaywallEmail') ?: 'admin@greenshift.eu';

$searches = [
    ['query' => 'high performance computing HPC',           'subject' => 'HPC',                        'course' => 'IHPC'],
    ['query' => 'artificial intelligence transport',        'subject' => 'AI',                         'course' => 'AIHPC,IAI'],
    ['query' => 'green digital innovation transport',       'subject' => 'Green Digital Innovation',   'course' => 'GDIT'],
    ['query' => 'numerical modelling simulation CFD',       'subject' => 'Numerical Modelling',        'course' => 'NMS'],
    ['query' => 'parallel distributed programming MPI',     'subject' => 'Parallel Programming',       'course' => 'PDP'],
    ['query' => 'open science FAIR data',                   'subject' => 'Open Science',               'course' => 'IOS'],
    ['query' => 'machine learning deep learning neural',    'subject' => 'Machine Learning',           'course' => 'MDL'],
    ['query' => 'HPC applications scientific computing',    'subject' => 'HPC',                        'course' => 'IHPC,AIHPC'],
    ['query' => 'sustainable transport digital twin',       'subject' => 'Transport',                  'course' => 'GDIT,NMS'],
    ['query' => 'research methods computational science',   'subject' => 'HPC',                        'course' => 'RM'],
];

$perSearch = 15;
$totalInserted = 0;
$totalSkipped = 0;

echo "=== Populating Academic Library ===\n\n";

foreach ($searches as $s) {
    $query   = $s['query'];
    $subject = $s['subject'];
    $course  = $s['course'];

    echo "Searching Crossref: \"{$query}\" ...\n";

    $url = 'https://api.crossref.org/works?query=' . urlencode($query)
         . '&rows=' . $perSearch
         . '&sort=relevance&order=desc'
         . '&filter=type:journal-article,from-pub-date:2018'
         . '&select=DOI,title,author,container-title,published-print,published-online,abstract,publisher,volume,issue,page,ISSN,subject,type';

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['User-Agent: GibbonAcademicLibrary/1.0 (mailto:' . $unpaywallEmail . ')']);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        echo "  ERROR: Crossref returned HTTP {$httpCode}\n";
        continue;
    }

    $data = json_decode($response, true);
    $items = $data['message']['items'] ?? [];
    echo "  Found " . count($items) . " results\n";

    foreach ($items as $item) {
        $doi = $item['DOI'] ?? '';
        if (empty($doi)) continue;

        // Check if already exists
        $existing = $pdo->selectOne(
            "SELECT academicLibraryResourceID FROM academicLibraryResource WHERE doi = :doi",
            ['doi' => $doi]
        );
        if (!empty($existing)) {
            $totalSkipped++;
            continue;
        }

        $title = is_array($item['title'] ?? null) ? ($item['title'][0] ?? '') : ($item['title'] ?? '');
        if (empty($title)) continue;

        // Authors
        $authors = [];
        foreach ($item['author'] ?? [] as $a) {
            $name = trim(($a['given'] ?? '') . ' ' . ($a['family'] ?? ''));
            if ($name) $authors[] = $name;
        }

        // Journal
        $journal = is_array($item['container-title'] ?? null) ? ($item['container-title'][0] ?? '') : ($item['container-title'] ?? '');

        // Year
        $dateParts = $item['published-print']['date-parts'][0] ?? $item['published-online']['date-parts'][0] ?? [];
        $year = $dateParts[0] ?? null;

        // Abstract
        $abstract = strip_tags(html_entity_decode($item['abstract'] ?? ''));

        // Keywords
        $keywords = is_array($item['subject'] ?? null) ? implode(', ', $item['subject']) : '';

        // ISSN
        $issn = is_array($item['ISSN'] ?? null) ? ($item['ISSN'][0] ?? '') : '';

        // Type
        $typeMap = [
            'journal-article'    => 'Journal Article',
            'book-chapter'       => 'Book Chapter',
            'proceedings-article' => 'Conference Paper',
        ];
        $resourceType = $typeMap[$item['type'] ?? ''] ?? 'Journal Article';

        // Check Unpaywall for OA
        $oaURL = '';
        $isOA = 'N';

        $upURL = 'https://api.unpaywall.org/v2/' . urlencode($doi) . '?email=' . urlencode($unpaywallEmail);
        $ch = curl_init($upURL);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $upResponse = curl_exec($ch);
        $upCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($upCode === 200) {
            $upData = json_decode($upResponse, true);
            $isOA = ($upData['is_oa'] ?? false) ? 'Y' : 'N';
            $bestOA = $upData['best_oa_location'] ?? null;
            if ($bestOA) {
                $oaURL = $bestOA['url_for_pdf'] ?? $bestOA['url'] ?? '';
            }
        }

        // Insert
        $insertData = [
            'title'                 => mb_substr($title, 0, 500),
            'authors'               => implode(', ', $authors),
            'journal'               => mb_substr($journal, 0, 255),
            'year'                  => $year,
            'abstract'              => $abstract,
            'doi'                   => $doi,
            'doiURL'                => 'https://doi.org/' . $doi,
            'oaURL'                 => $oaURL ?: null,
            'localFilePath'         => null,
            'resourceType'          => $resourceType,
            'subjectArea'           => $subject,
            'courseTag'              => $course,
            'yearLevelTag'          => '',
            'keywords'              => mb_substr($keywords, 0, 500),
            'issn'                  => $issn,
            'publisher'             => mb_substr($item['publisher'] ?? '', 0, 255),
            'volume'                => mb_substr($item['volume'] ?? '', 0, 30),
            'issue'                 => mb_substr($item['issue'] ?? '', 0, 30),
            'pages'                 => mb_substr($item['page'] ?? '', 0, 50),
            'isOA'                  => $isOA,
            'active'                => 'Y',
            'gibbonPersonIDCreated' => '0000000001',
        ];

        $cols = implode(', ', array_keys($insertData));
        $holders = implode(', ', array_map(fn($k) => ':' . $k, array_keys($insertData)));

        try {
            $pdo->insert("INSERT INTO academicLibraryResource ($cols) VALUES ($holders)", $insertData);
            $totalInserted++;
            $oaTag = ($isOA === 'Y') ? ' [OA]' : '';
            echo "  + {$doi}{$oaTag} — " . mb_substr($title, 0, 60) . "\n";
        } catch (\Exception $e) {
            echo "  ! SKIP {$doi}: " . $e->getMessage() . "\n";
            $totalSkipped++;
        }

        // Rate limit: be polite to APIs
        usleep(200000); // 200ms between requests
    }

    echo "\n";
    // Pause between searches
    sleep(1);
}

echo "=== Done ===\n";
echo "Inserted: {$totalInserted}\n";
echo "Skipped: {$totalSkipped}\n";

// Show final count
$count = $pdo->selectOne("SELECT COUNT(*) FROM academicLibraryResource WHERE active = 'Y'");
$finalCount = is_array($count) ? array_values($count)[0] : $count;
echo "Total resources in library: {$finalCount}\n";
