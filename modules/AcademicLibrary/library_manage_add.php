<?php
use Gibbon\Forms\Form;
use Gibbon\Domain\System\SettingGateway;

if (!isActionAccessible($guid, $connection2, '/modules/AcademicLibrary/library_manage.php')) {
    $page->addError(__('You do not have access to this action.')); return;
}

$page->breadcrumbs->add(__('Manage Resources'), 'library_manage.php')->add(__('Add Resource'));

$settingGateway = $container->get(SettingGateway::class);
$subjectAreas = array_filter(array_map('trim', explode(',', $settingGateway->getSettingByScope('AcademicLibrary', 'subjectAreas') ?: '')));
$subjectOptions = array_combine($subjectAreas, $subjectAreas);

$doiAjaxURL = $session->get('absoluteURL') . '/modules/AcademicLibrary/library_doi_ajax.php';

// DOI Lookup section
echo '<div class="p-4 bg-blue-50 border border-blue-200 rounded-lg mb-6">';
echo '<h4 class="text-sm font-semibold mb-2">' . __('Quick Add: Paste a DOI') . '</h4>';
echo '<div class="flex gap-2">';
echo '<input type="text" id="doi-input" placeholder="e.g. 10.1000/xyz123" class="flex-1 p-2 border rounded text-sm">';
echo '<button type="button" id="doi-fetch-btn" class="px-4 py-2 bg-blue-600 text-white text-sm rounded hover:bg-blue-700">' . __('Fetch') . '</button>';
echo '</div>';
echo '<p id="doi-status" class="text-xs text-gray-500 mt-1"></p>';
echo '</div>';

$form = Form::create('addResource', $session->get('absoluteURL') . '/modules/AcademicLibrary/library_manage_addProcess.php', 'post');
$form->setTitle(__('Resource Details'));
$form->addHiddenValue('address', $session->get('address'));

$row = $form->addRow();
    $row->addLabel('title', __('Title'));
    $row->addTextField('title')->required()->maxLength(500);

$row = $form->addRow();
    $row->addLabel('authors', __('Authors'));
    $row->addTextField('authors')->maxLength(500);

$row = $form->addRow();
    $row->addLabel('journal', __('Journal / Publication'));
    $row->addTextField('journal')->maxLength(255);

$row = $form->addRow();
    $row->addLabel('year', __('Year'));
    $row->addNumber('year')->minimum(1900)->maximum(2100);

$row = $form->addRow();
    $row->addLabel('abstract', __('Abstract'));
    $row->addTextArea('abstract')->setRows(4);

$row = $form->addRow();
    $row->addLabel('doi', __('DOI'));
    $row->addTextField('doi')->maxLength(255);

$row = $form->addRow();
    $row->addLabel('doiURL', __('Publisher URL'));
    $row->addURL('doiURL');

$row = $form->addRow();
    $row->addLabel('oaURL', __('Open Access PDF URL'));
    $row->addURL('oaURL');

$row = $form->addRow();
    $row->addLabel('localFile', __('Upload PDF'))->description(__('Overrides OA URL when available.'));
    $row->addFileUpload('localFile')->accepts('.pdf');

$row = $form->addRow();
    $row->addLabel('resourceType', __('Resource Type'));
    $row->addSelect('resourceType')->fromArray([
        'Journal Article'   => 'Journal Article',
        'Book Chapter'      => 'Book Chapter',
        'Conference Paper'  => 'Conference Paper',
        'Report'            => 'Report',
        'Thesis'            => 'Thesis',
        'Internal Document' => 'Internal Document',
        'Other'             => 'Other',
    ])->required()->selected('Journal Article');

$row = $form->addRow();
    $row->addLabel('subjectArea', __('Subject Area'));
    $row->addSelect('subjectArea')->fromArray($subjectOptions)->placeholder();

$row = $form->addRow();
    $row->addLabel('courseTag', __('Course Tags'))->description(__('Comma-separated course short names.'));
    $row->addTextField('courseTag')->maxLength(255);

$row = $form->addRow();
    $row->addLabel('yearLevelTag', __('Year Level Tags'))->description(__('Comma-separated year levels.'));
    $row->addTextField('yearLevelTag')->maxLength(255);

$row = $form->addRow();
    $row->addLabel('keywords', __('Keywords'))->description(__('Comma-separated.'));
    $row->addTextField('keywords')->maxLength(500);

$row = $form->addRow();
    $row->addLabel('publisher', __('Publisher'));
    $row->addTextField('publisher')->maxLength(255);

$row = $form->addRow();
    $row->addLabel('volume', __('Volume'));
    $row->addTextField('volume')->maxLength(30);

$row = $form->addRow();
    $row->addLabel('issue', __('Issue'));
    $row->addTextField('issue')->maxLength(30);

$row = $form->addRow();
    $row->addLabel('pages', __('Pages'));
    $row->addTextField('pages')->maxLength(50);

$row = $form->addRow();
    $row->addSubmit();

echo $form->getOutput();

// DOI fetch JavaScript
echo <<<JS
<script>
document.getElementById('doi-fetch-btn').addEventListener('click', function() {
    var doi = document.getElementById('doi-input').value.trim();
    if (!doi) return;

    var statusEl = document.getElementById('doi-status');
    statusEl.textContent = 'Fetching from Crossref & Unpaywall...';
    statusEl.className = 'text-xs text-blue-600 mt-1';

    fetch('{$doiAjaxURL}?doi=' + encodeURIComponent(doi))
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.error) {
                statusEl.textContent = 'Error: ' + data.error;
                statusEl.className = 'text-xs text-red-600 mt-1';
                return;
            }
            statusEl.textContent = 'Found! Form pre-filled.';
            statusEl.className = 'text-xs text-green-600 mt-1';

            // Fill form fields
            var fields = {
                'title': data.title, 'authors': data.authors, 'journal': data.journal,
                'year': data.year, 'abstract': data.abstract, 'doi': data.doi,
                'doiURL': data.doiURL, 'oaURL': data.oaURL, 'publisher': data.publisher,
                'volume': data.volume, 'issue': data.issue, 'pages': data.pages,
                'keywords': data.keywords, 'issn': data.issn, 'resourceType': data.resourceType
            };
            for (var key in fields) {
                var el = document.getElementById(key);
                if (el && fields[key]) el.value = fields[key];
            }
            // Check OA checkbox
            if (data.isOA === 'Y') {
                var oaEl = document.getElementById('isOA');
                if (oaEl) oaEl.value = 'Y';
            }
        })
        .catch(function() {
            statusEl.textContent = 'Network error. Please try again.';
            statusEl.className = 'text-xs text-red-600 mt-1';
        });
});
</script>
JS;
