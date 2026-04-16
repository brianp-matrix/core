<?php
/*
AcademicLibrary — library_browse.php
Student-facing: search and access academic resources with AJAX search and PDF viewer.
*/

use Gibbon\Domain\System\SettingGateway;

if (!isActionAccessible($guid, $connection2, '/modules/AcademicLibrary/library_browse.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$page->breadcrumbs->add(__('Academic Library'));

$settingGateway = $container->get(SettingGateway::class);
$subjectAreas = array_filter(array_map('trim', explode(',', $settingGateway->getSettingByScope('AcademicLibrary', 'subjectAreas') ?: '')));

// Resource type counts for display
$counts = $pdo->select("SELECT resourceType, COUNT(*) AS total FROM academicLibraryResource WHERE active = 'Y' GROUP BY resourceType")->fetchAll();
$totalResources = array_sum(array_column($counts, 'total'));

$ajaxURL = $session->get('absoluteURL') . '/modules/AcademicLibrary/library_search_ajax.php';
$viewerURL = $session->get('absoluteURL') . '/index.php?q=/modules/AcademicLibrary/library_viewer.php';
$absoluteURL = $session->get('absoluteURL');

echo '<div class="mb-6">';

// Search box
echo '<div class="relative mb-4">';
echo '<input type="text" id="library-search" placeholder="' . __('Search by title, author, keyword, or subject...') . '" class="w-full p-3 pl-10 border rounded-lg text-sm focus:ring-2 focus:ring-blue-300 focus:border-blue-400" autocomplete="off">';
echo '<svg class="absolute left-3 top-3.5 w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>';
echo '</div>';

// Filters
echo '<div class="flex flex-wrap gap-2 mb-4">';
echo '<button class="library-filter text-xs px-3 py-1.5 rounded-full border bg-blue-100 text-blue-700 border-blue-300 cursor-pointer" data-filter="">' . __('All') . ' (' . $totalResources . ')</button>';
foreach ($counts as $c) {
    echo '<button class="library-filter text-xs px-3 py-1.5 rounded-full border bg-gray-100 text-gray-600 border-gray-200 cursor-pointer" data-filter="' . htmlspecialchars($c['resourceType']) . '">' . htmlspecialchars($c['resourceType']) . ' (' . $c['total'] . ')</button>';
}
echo '</div>';

// Subject area chips
if (!empty($subjectAreas)) {
    echo '<div class="flex flex-wrap gap-1 mb-4">';
    foreach ($subjectAreas as $area) {
        echo '<button class="subject-filter text-xs px-2 py-1 rounded border bg-white text-gray-500 border-gray-200 cursor-pointer hover:bg-green-50 hover:text-green-700 hover:border-green-300" data-subject="' . htmlspecialchars($area) . '">' . htmlspecialchars($area) . '</button>';
    }
    echo '</div>';
}

echo '</div>';

// Results container
echo '<div id="library-results">';
echo '<p class="text-gray-400 text-sm text-center py-8">' . __('Start typing to search, or browse by category above.') . '</p>';
echo '</div>';

// Loading indicator
echo '<div id="library-loading" style="display:none" class="text-center py-4"><span class="text-gray-400 text-sm">' . __('Searching...') . '</span></div>';

// PDF Viewer Modal
echo <<<HTML
<div id="pdf-modal" style="display:none" class="fixed inset-0 z-50 bg-black bg-opacity-75 flex items-center justify-center">
    <div class="relative bg-white rounded-lg w-full h-full max-w-6xl max-h-[95vh] m-4 flex flex-col">
        <div class="flex justify-between items-center p-3 border-b">
            <h3 id="pdf-modal-title" class="text-sm font-semibold truncate flex-1 mr-4"></h3>
            <div class="flex gap-2">
                <a id="pdf-download-btn" href="#" target="_blank" class="text-xs px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700 no-underline">Download PDF</a>
                <button onclick="closePDFModal()" class="text-gray-500 hover:text-gray-700 text-xl leading-none px-2">&times;</button>
            </div>
        </div>
        <div class="flex-1 overflow-hidden">
            <iframe id="pdf-viewer-frame" class="w-full h-full border-0" src=""></iframe>
        </div>
    </div>
</div>
HTML;

// JavaScript
echo <<<JS
<script>
(function() {
    var ajaxURL = '{$ajaxURL}';
    var viewerURL = '{$viewerURL}';
    var absoluteURL = '{$absoluteURL}';
    var searchInput = document.getElementById('library-search');
    var resultsDiv = document.getElementById('library-results');
    var loadingDiv = document.getElementById('library-loading');
    var activeFilter = '';
    var activeSubject = '';
    var searchTimer = null;

    // Search on typing
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(doSearch, 300);
    });

    // Type filters
    document.querySelectorAll('.library-filter').forEach(function(btn) {
        btn.addEventListener('click', function() {
            activeFilter = this.dataset.filter;
            document.querySelectorAll('.library-filter').forEach(function(b) {
                b.className = b.className.replace(/bg-blue-100 text-blue-700 border-blue-300/g, 'bg-gray-100 text-gray-600 border-gray-200');
            });
            this.className = this.className.replace(/bg-gray-100 text-gray-600 border-gray-200/g, 'bg-blue-100 text-blue-700 border-blue-300');
            doSearch();
        });
    });

    // Subject filters
    document.querySelectorAll('.subject-filter').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (activeSubject === this.dataset.subject) {
                activeSubject = '';
                this.className = this.className.replace(/bg-green-50 text-green-700 border-green-300/g, 'bg-white text-gray-500 border-gray-200');
            } else {
                document.querySelectorAll('.subject-filter').forEach(function(b) {
                    b.className = b.className.replace(/bg-green-50 text-green-700 border-green-300/g, 'bg-white text-gray-500 border-gray-200');
                });
                activeSubject = this.dataset.subject;
                this.className = this.className.replace(/bg-white text-gray-500 border-gray-200/g, 'bg-green-50 text-green-700 border-green-300');
            }
            doSearch();
        });
    });

    function doSearch() {
        var q = searchInput.value.trim();
        // Allow empty search to show all resources

        loadingDiv.style.display = 'block';
        resultsDiv.innerHTML = '';

        var params = 'q=' + encodeURIComponent(q);
        if (activeFilter) params += '&type=' + encodeURIComponent(activeFilter);
        if (activeSubject) params += '&subject=' + encodeURIComponent(activeSubject);

        fetch(ajaxURL + '?' + params)
            .then(function(r) { return r.json(); })
            .then(function(data) {
                loadingDiv.style.display = 'none';
                if (!data.results || data.results.length === 0) {
                    resultsDiv.innerHTML = '<p class="text-gray-400 text-sm text-center py-8">No results found.</p>';
                    return;
                }
                var html = '<div class="space-y-3">';
                data.results.forEach(function(r) {
                    html += renderResult(r);
                });
                html += '</div>';
                if (data.total > data.results.length) {
                    html += '<p class="text-center text-xs text-gray-400 mt-3">Showing ' + data.results.length + ' of ' + data.total + ' results</p>';
                }
                resultsDiv.innerHTML = html;
            })
            .catch(function() {
                loadingDiv.style.display = 'none';
                resultsDiv.innerHTML = '<p class="text-red-500 text-sm text-center py-4">Search error. Please try again.</p>';
            });
    }

    function renderResult(r) {
        var typeColors = {
            'Journal Article': '#2563EB', 'Book Chapter': '#7C3AED', 'Conference Paper': '#059669',
            'Report': '#D97706', 'Thesis': '#EC4899', 'Internal Document': '#6B7280', 'Other': '#6B7280'
        };
        var tc = typeColors[r.resourceType] || '#6B7280';

        // Determine access buttons
        var accessBtns = '';
        if (r.localFilePath) {
            accessBtns += '<button onclick="openPDFViewer(\'' + esc(absoluteURL + '/' + r.localFilePath) + '\', \'' + esc(r.title) + '\')" class="text-xs px-3 py-1 bg-green-600 text-white rounded hover:bg-green-700 cursor-pointer no-underline">Read Online</button> ';
            accessBtns += '<a href="' + esc(absoluteURL + '/' + r.localFilePath) + '" download class="text-xs px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700 no-underline">Download PDF</a> ';
        } else if (r.oaURL) {
            accessBtns += '<a href="' + esc(r.oaURL) + '" target="_blank" class="text-xs px-3 py-1 bg-green-600 text-white rounded hover:bg-green-700 no-underline">Read Online</a> ';
        }
        if (r.doiURL) {
            accessBtns += '<a href="' + esc(r.doiURL) + '" target="_blank" class="text-xs px-3 py-1 bg-gray-600 text-white rounded hover:bg-gray-700 no-underline">View Source</a>';
        }

        // Tags
        var tags = '';
        if (r.subjectArea) tags += '<span class="text-xs px-1.5 py-0.5 rounded bg-green-100 text-green-700">' + esc(r.subjectArea) + '</span> ';
        if (r.courseTag) {
            r.courseTag.split(',').forEach(function(c) {
                c = c.trim();
                if (c) tags += '<span class="text-xs px-1.5 py-0.5 rounded bg-purple-100 text-purple-700">' + esc(c) + '</span> ';
            });
        }

        var abstractHTML = '';
        if (r.abstract) {
            var shortAbstract = r.abstract.length > 200 ? r.abstract.substring(0, 200) + '...' : r.abstract;
            var uid = 'abs-' + r.academicLibraryResourceID;
            abstractHTML = '<div class="mt-1">'
                + '<p class="text-xs text-gray-500" id="' + uid + '-short">' + esc(shortAbstract);
            if (r.abstract.length > 200) {
                abstractHTML += ' <a onclick="document.getElementById(\'' + uid + '-short\').style.display=\'none\';document.getElementById(\'' + uid + '-full\').style.display=\'block\';" class="text-blue-600 cursor-pointer">more</a>';
            }
            abstractHTML += '</p>'
                + '<p class="text-xs text-gray-500" id="' + uid + '-full" style="display:none">' + esc(r.abstract)
                + ' <a onclick="document.getElementById(\'' + uid + '-full\').style.display=\'none\';document.getElementById(\'' + uid + '-short\').style.display=\'block\';" class="text-blue-600 cursor-pointer">less</a></p>'
                + '</div>';
        }

        // Citation line
        var cite = '';
        if (r.authors) cite += esc(r.authors);
        if (r.journal) cite += (cite ? ' — ' : '') + '<em>' + esc(r.journal) + '</em>';
        if (r.volume) cite += ', ' + esc(r.volume);
        if (r.issue) cite += '(' + esc(r.issue) + ')';
        if (r.pages) cite += ', pp. ' + esc(r.pages);
        if (r.year) cite += ' (' + r.year + ')';

        var oaBadge = (r.isOA === 'Y') ? ' <span class="text-xs px-1.5 py-0.5 rounded bg-yellow-100 text-yellow-700 font-semibold">OA</span>' : '';

        return '<div class="p-4 bg-white rounded-lg border hover:shadow-sm transition">'
            + '<div class="flex justify-between items-start gap-3">'
            + '<div class="flex-1 min-w-0">'
            + '<h4 class="text-sm font-semibold text-gray-900 leading-snug">' + esc(r.title) + oaBadge + '</h4>'
            + '<p class="text-xs text-gray-500 mt-0.5">' + cite + '</p>'
            + '<div class="flex flex-wrap gap-1 mt-1.5">'
            + '<span style="display:inline-block;padding:1px 6px;border-radius:3px;font-size:10px;font-weight:600;background:' + tc + '20;color:' + tc + ';border:1px solid ' + tc + '40">' + esc(r.resourceType) + '</span> '
            + tags
            + '</div>'
            + abstractHTML
            + '</div>'
            + '<div class="flex flex-col gap-1 flex-shrink-0">' + accessBtns + '</div>'
            + '</div>'
            + '</div>';
    }

    function esc(str) {
        if (!str) return '';
        var div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    // PDF Viewer Modal
    window.openPDFViewer = function(url, title) {
        document.getElementById('pdf-modal-title').textContent = title;
        document.getElementById('pdf-viewer-frame').src = url;
        document.getElementById('pdf-download-btn').href = url;
        document.getElementById('pdf-modal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    };

    window.closePDFModal = function() {
        document.getElementById('pdf-modal').style.display = 'none';
        document.getElementById('pdf-viewer-frame').src = '';
        document.body.style.overflow = '';
    };

    // Close modal on Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closePDFModal();
    });

    // Initial load — show all
    doSearch();
})();
</script>
JS;
