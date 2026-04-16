<?php
/*
AcademicLibrary — library_search_ajax.php
AJAX endpoint for student search. Returns JSON results.
*/

require_once '../../gibbon.php';

header('Content-Type: application/json');

// Check session is active
if (!$session->has('gibbonPersonID')) {
    echo json_encode(['error' => 'Not logged in', 'results' => [], 'total' => 0]); exit;
}

$q       = trim($_GET['q'] ?? '');
$type    = trim($_GET['type'] ?? '');
$subject = trim($_GET['subject'] ?? '');
$limit   = 30;

$where = ["r.active = 'Y'"];
$params = [];

if (!empty($type)) {
    $where[] = "r.resourceType = :type";
    $params['type'] = $type;
}
if (!empty($subject)) {
    $where[] = "r.subjectArea LIKE :subject";
    $params['subject'] = '%' . $subject . '%';
}

if (!empty($q)) {
    $where[] = "(r.title LIKE :q OR r.authors LIKE :q OR r.journal LIKE :q OR r.keywords LIKE :q OR r.abstract LIKE :q OR r.subjectArea LIKE :q OR r.courseTag LIKE :q)";
    $params['q'] = '%' . $q . '%';
}

$whereSQL = implode(' AND ', $where);

try {
    $results = $pdo->select(
        "SELECT * FROM academicLibraryResource AS r WHERE {$whereSQL} ORDER BY r.year DESC, r.title LIMIT {$limit}",
        $params
    )->fetchAll();

    $totalResult = $pdo->selectOne(
        "SELECT COUNT(*) FROM academicLibraryResource AS r WHERE {$whereSQL}",
        $params
    );
    $total = is_array($totalResult) ? (int) array_values($totalResult)[0] : (int) $totalResult;

    echo json_encode([
        'results' => $results ?: [],
        'total'   => $total,
        'query'   => $q,
    ]);
} catch (\Throwable $e) {
    echo json_encode(['error' => $e->getMessage(), 'results' => [], 'total' => 0]);
}
exit;
