<?php
/*
AcademicLibrary — library_viewer.php
Full-page embedded PDF viewer for a resource.
*/

use Gibbon\Module\AcademicLibrary\Domain\ResourceGateway;

if (!isActionAccessible($guid, $connection2, '/modules/AcademicLibrary/library_browse.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$id = $_GET['academicLibraryResourceID'] ?? '';
$gateway = $container->get(ResourceGateway::class);
$resource = $gateway->getResourceByID($id);

if (empty($resource)) { $page->addError(__('Resource not found.')); return; }

$page->breadcrumbs->add(__('Academic Library'), 'library_browse.php')->add(htmlspecialchars($resource['title']));

$pdfURL = '';
$externalURL = '';
if (!empty($resource['localFilePath'])) {
    $pdfURL = $session->get('absoluteURL') . '/' . $resource['localFilePath'];
} elseif (!empty($resource['oaURL'])) {
    $externalURL = $resource['oaURL'];
}

// Resource info header
echo '<div class="mb-4 p-4 bg-white rounded-lg border">';
echo '<h3 class="text-base font-semibold">' . htmlspecialchars($resource['title']) . '</h3>';
if (!empty($resource['authors'])) echo '<p class="text-sm text-gray-600">' . htmlspecialchars($resource['authors']) . '</p>';

$cite = '';
if ($resource['journal']) $cite .= '<em>' . htmlspecialchars($resource['journal']) . '</em>';
if ($resource['volume']) $cite .= ', ' . htmlspecialchars($resource['volume']);
if ($resource['issue']) $cite .= '(' . htmlspecialchars($resource['issue']) . ')';
if ($resource['pages']) $cite .= ', pp. ' . htmlspecialchars($resource['pages']);
if ($resource['year']) $cite .= ' (' . $resource['year'] . ')';
if ($cite) echo '<p class="text-xs text-gray-500 mt-1">' . $cite . '</p>';

echo '<div class="flex gap-2 mt-2">';
if ($pdfURL) {
    echo '<a href="' . htmlspecialchars($pdfURL) . '" download class="text-xs px-3 py-1 bg-blue-600 text-white rounded no-underline">' . __('Download PDF') . '</a>';
} elseif ($externalURL) {
    echo '<a href="' . htmlspecialchars($externalURL) . '" target="_blank" class="text-xs px-3 py-1 bg-green-600 text-white rounded no-underline">' . __('Read Online') . '</a>';
}
if ($resource['doiURL']) {
    echo '<a href="' . htmlspecialchars($resource['doiURL']) . '" target="_blank" class="text-xs px-3 py-1 bg-gray-600 text-white rounded no-underline">' . __('View Source (DOI)') . '</a>';
}
echo '</div>';
echo '</div>';

// Embedded PDF viewer — only for local files (external URLs hit CAPTCHAs/paywalls in iframes)
if ($pdfURL) {
    echo '<div class="w-full" style="height:80vh">';
    echo '<iframe src="' . htmlspecialchars($pdfURL) . '" class="w-full h-full border rounded" style="min-height:600px"></iframe>';
    echo '</div>';
} elseif ($externalURL) {
    echo '<p class="mt-4 text-gray-500">' . __('This resource is hosted externally. Click "Read Online" above to open it in a new tab.') . '</p>';
} else {
    echo '<p class="text-gray-500">' . __('No PDF available for this resource.') . '</p>';
    if ($resource['doiURL']) {
        echo '<p class="mt-2"><a href="' . htmlspecialchars($resource['doiURL']) . '" target="_blank" class="text-blue-600">' . __('View at publisher site →') . '</a></p>';
    }
}
