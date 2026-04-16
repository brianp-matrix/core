<?php
/*
Student Dashboard — elective_courses.php
Admin: manage Core/Elective designations on programme-course mappings.
*/

use Gibbon\Forms\Form;
use Gibbon\Tables\DataTable;
use Gibbon\Services\Format;
use Gibbon\Domain\System\SettingGateway;


if (!isActionAccessible($guid, $connection2, '/modules/Student Dashboard/elective_windows.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Manage Elective Configuration'));

// Sub-navigation tabs
echo '<ul class="flex border-b mb-4" style="list-style:none;padding:0;margin:0 0 16px 0">';
echo '<li style="margin-right:4px"><a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Student Dashboard/elective_windows.php" class="inline-block px-4 py-2 text-sm text-gray-500 hover:text-gray-700">' . __('Selection Windows') . '</a></li>';
echo '<li style="margin-right:4px"><a href="' . $session->get('absoluteURL') . '/index.php?q=/modules/Student Dashboard/elective_courses.php" class="inline-block px-4 py-2 text-sm font-medium border border-b-0 rounded-t bg-white" style="margin-bottom:-1px;border-bottom:2px solid white">' . __('Core/Elective Courses') . '</a></li>';
echo '</ul>';

$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$settingGateway = $container->get(SettingGateway::class);
$programmeFilter = $_GET['programme'] ?? '';

// Filter form
$programmeOptions = ['' => __('All Programmes')] + array_combine($programmes = array_filter(array_map('trim', explode(',', $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: ''))), $programmes);

$filterForm = Form::create('filterCourses', $session->get('absoluteURL') . '/index.php', 'get');
$filterForm->setClass('noIntBorder w-full');
$filterForm->addHiddenValue('q', '/modules/Student Dashboard/elective_courses.php');

$row = $filterForm->addRow();
    $row->addLabel('programme', __('Programme'));
    $row->addSelect('programme')->fromArray($programmeOptions)->selected($programmeFilter);

$row = $filterForm->addRow();
    $row->addSearchSubmit($session, __('Clear Filters'));

echo $filterForm->getOutput();

// Get terms
$terms = $pdo->select(
    "SELECT gibbonSchoolYearTermID, name FROM gibbonSchoolYearTerm WHERE gibbonSchoolYearID = :y ORDER BY sequenceNumber",
    ['y' => $gibbonSchoolYearID]
)->fetchAll(\PDO::FETCH_KEY_PAIR);

// Get mappings
$sql = "SELECT pc.*, c.name AS courseName, c.nameShort AS courseShort,
               cc.name AS className, cc.nameShort AS classShort,
               t.name AS termName
        FROM admissionsPipelineProgrammeCourse AS pc
        JOIN gibbonCourseClass AS cc ON cc.gibbonCourseClassID = pc.gibbonCourseClassID
        JOIN gibbonCourse AS c ON c.gibbonCourseID = cc.gibbonCourseID
        LEFT JOIN gibbonSchoolYearTerm AS t ON t.gibbonSchoolYearTermID = pc.gibbonSchoolYearTermID";

$params = [];
if (!empty($programmeFilter)) {
    $sql .= " WHERE pc.programme = :programme";
    $params['programme'] = $programmeFilter;
}
$sql .= " ORDER BY pc.programme, c.nameShort";

$mappings = $pdo->select($sql, $params)->fetchAll();

echo '<h3>' . __('Course Mappings') . '</h3>';

if (empty($mappings)) {
    echo '<p class="text-gray-500">' . __('No programme-course mappings found. Add them in Admissions Pipeline > Course Mappings first.') . '</p>';
} else {
    echo '<form method="post" action="' . $session->get('absoluteURL') . '/modules/Student Dashboard/elective_courses_editProcess.php">';
    echo '<input type="hidden" name="address" value="' . $session->get('address') . '">';

    echo '<table class="w-full text-sm">';
    echo '<thead><tr class="border-b bg-gray-50">';
    echo '<th class="p-2 text-left">' . __('Programme') . '</th>';
    echo '<th class="p-2 text-left">' . __('Course') . '</th>';
    echo '<th class="p-2 text-left">' . __('Class') . '</th>';
    echo '<th class="p-2 text-left">' . __('Type') . '</th>';
    echo '<th class="p-2 text-left">' . __('ECTS') . '</th>';
    echo '<th class="p-2 text-left">' . __('Term') . '</th>';
    echo '<th class="p-2 text-left">' . __('Auto Enrol') . '</th>';
    echo '</tr></thead><tbody>';

    foreach ($mappings as $m) {
        $id = $m['admissionsPipelineProgrammeCourseID'];
        echo '<tr class="border-b">';
        echo '<td class="p-2">' . htmlspecialchars($m['programme']) . '</td>';
        echo '<td class="p-2">' . htmlspecialchars($m['courseShort'] . ' — ' . $m['courseName']) . '</td>';
        echo '<td class="p-2">' . htmlspecialchars($m['className']) . '</td>';

        // Course type select
        echo '<td class="p-2"><select name="courseType[' . $id . ']" class="w-full text-sm p-1 border rounded">';
        echo '<option value="Core"' . ($m['courseType'] === 'Core' ? ' selected' : '') . '>Core</option>';
        echo '<option value="Elective"' . ($m['courseType'] === 'Elective' ? ' selected' : '') . '>Elective</option>';
        echo '</select></td>';

        // ECTS
        $ectsVal = $m['ects'] !== null ? (float) $m['ects'] : '';
        echo '<td class="p-2"><input type="number" name="ects[' . $id . ']" step="0.5" min="0" max="999" class="w-20 text-sm p-1 border rounded" value="' . $ectsVal . '"></td>';

        // Term select
        echo '<td class="p-2"><select name="termID[' . $id . ']" class="w-full text-sm p-1 border rounded">';
        echo '<option value="">All Terms</option>';
        foreach ($terms as $tID => $tName) {
            $sel = ($m['gibbonSchoolYearTermID'] == $tID) ? ' selected' : '';
            echo '<option value="' . $tID . '"' . $sel . '>' . htmlspecialchars($tName) . '</option>';
        }
        echo '</select></td>';

        // Auto enrol
        echo '<td class="p-2"><select name="autoEnrol[' . $id . ']" class="w-full text-sm p-1 border rounded">';
        echo '<option value="Y"' . ($m['autoEnrol'] === 'Y' ? ' selected' : '') . '>Yes</option>';
        echo '<option value="N"' . ($m['autoEnrol'] === 'N' ? ' selected' : '') . '>No</option>';
        echo '</select></td>';

        echo '</tr>';
    }

    echo '</tbody></table>';
    echo '<div class="mt-4"><input type="submit" value="' . __('Save Changes') . '" class="button"></div>';
    echo '</form>';
}
