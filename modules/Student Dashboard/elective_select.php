<?php
/*
Student Dashboard — elective_select.php
Student self-service: view available electives and make selections.
*/

use Gibbon\Forms\Form;
use Gibbon\Services\Format;
use Gibbon\Module\StudentDashboard\Domain\CourseSelectionGateway;

if (!isActionAccessible($guid, $connection2, '/modules/Student Dashboard/elective_select.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$page->breadcrumbs->add(__('Select Electives'));

$page->return->addReturns([
    'success0' => __('Your elective selections have been submitted.'),
    'error3'   => __('You have exceeded the maximum number of electives.'),
    'error4'   => __('The selection window is closed.'),
    'error5'   => __('One or more selected courses are full.'),
    'error6'   => __('Your selections would exceed the ECTS credit target for this window.'),
]);

$gibbonPersonID     = $session->get('gibbonPersonID');
$gibbonSchoolYearID = $session->get('gibbonSchoolYearID');
$gateway            = $container->get(CourseSelectionGateway::class);

// Resolve student's programme
$programmeResult = $gateway->getStudentProgramme($gibbonPersonID);

// getStudentProgramme returns raw value via selectOne with 1 column
$programme = is_array($programmeResult) ? ($programmeResult['programmeInterest'] ?? '') : (string) $programmeResult;

if (empty($programme)) {
    echo '<div class="p-4 bg-white rounded-lg border">';
    echo '<p class="text-gray-500">' . __('No programme found for your account. Please contact admissions.') . '</p>';
    echo '</div>';
    return;
}

echo '<div class="mb-4 p-3 bg-blue-50 border border-blue-200 rounded text-sm">';
echo '<strong>' . __('Your Programme:') . '</strong> ' . htmlspecialchars($programme);
echo '</div>';

// Get open selection windows
$windows = $gateway->getOpenWindows($gibbonSchoolYearID, $programme);

if (empty($windows)) {
    echo '<div class="p-4 bg-white rounded-lg border">';
    echo '<p class="text-gray-500">' . __('There are no elective selection windows open at this time. Check back later.') . '</p>';
    echo '</div>';
    return;
}

foreach ($windows as $window) {
    $windowID = $window['studentDashboardCourseSelectionWindowID'];
    $termID   = $window['gibbonSchoolYearTermID'];

    echo '<div class="mb-6 p-4 bg-white rounded-lg border">';
    echo '<h3 class="text-base font-semibold mb-1">' . htmlspecialchars($window['termName']) . ' — ' . __('Course Selection') . '</h3>';
    echo '<p class="text-sm text-gray-500 mb-3">';
    echo __('Select up to') . ' <strong>' . (int) $window['maxElectives'] . '</strong> ' . __('elective(s).');
    echo ' ' . __('Window closes') . ' ' . Format::date($window['dateClose']) . '.';
    if ($window['requiresApproval'] === 'Y') {
        echo ' <span class="text-amber-600">' . __('Selections require admin approval.') . '</span>';
    }
    echo '</p>';

    // --- Core Subjects ---
    $coreCourses = $gateway->getCoreCourses($programme, $termID);
    $coreECTS    = $gateway->sumCoreECTS($programme, $termID);

    if (!empty($coreCourses)) {
        echo '<h4 class="text-sm font-semibold mb-2">' . __('Core Subjects') . ' <span class="font-normal text-gray-500">(' . __('automatically assigned') . ')</span></h4>';
        echo '<div class="space-y-1 mb-4">';
        foreach ($coreCourses as $core) {
            $ectsLabel = $core['ects'] !== null ? ' — ' . (float) $core['ects'] . ' ECTS' : '';
            echo '<div class="flex justify-between items-center p-2 bg-green-50 rounded border border-green-200">';
            echo '<span class="text-sm">' . htmlspecialchars($core['courseShort'] . ' — ' . $core['courseName']) . ' (' . htmlspecialchars($core['className']) . ')' . $ectsLabel . '</span>';
            echo '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:500;background:#05966920;color:#059669;border:1px solid #05966940">' . __('Core') . '</span>';
            echo '</div>';
        }
        echo '</div>';
    }

    // --- Elective Selections ---
    $mySelections = $gateway->getStudentSelections($windowID, $gibbonPersonID);
    $currentCount = $gateway->countStudentSelections($windowID, $gibbonPersonID);
    $electiveECTS = $gateway->sumStudentECTS($windowID, $gibbonPersonID);

    if (!empty($mySelections)) {
        echo '<h4 class="text-sm font-semibold mb-2">' . __('Your Elective Selections') . '</h4>';
        echo '<div class="space-y-1 mb-4">';
        $statusColors = ['Pending' => '#D97706', 'Approved' => '#059669', 'Rejected' => '#DC2626'];
        foreach ($mySelections as $sel) {
            $c = $statusColors[$sel['status']] ?? '#6B7280';
            $ectsLabel = $sel['ects'] !== null ? ' — ' . (float) $sel['ects'] . ' ECTS' : '';
            echo '<div class="flex justify-between items-center p-2 bg-gray-50 rounded border">';
            echo '<span class="text-sm">' . htmlspecialchars($sel['courseShort'] . ' — ' . $sel['courseName']) . ' (' . htmlspecialchars($sel['className']) . ')' . $ectsLabel . '</span>';
            echo '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:500;background:' . $c . '20;color:' . $c . ';border:1px solid ' . $c . '40">' . __($sel['status']) . '</span>';
            echo '</div>';
            if ($sel['status'] === 'Rejected' && !empty($sel['rejectionReason'])) {
                echo '<p class="text-xs text-red-600 ml-2">' . __('Reason:') . ' ' . htmlspecialchars($sel['rejectionReason']) . '</p>';
            }
        }
        echo '</div>';
    }

    // --- ECTS Progress (Core + Electives combined) ---
    $hasEctsTarget = !empty($window['ectsTarget']);
    $ectsTarget    = $hasEctsTarget ? (float) $window['ectsTarget'] : 0;
    $totalECTS     = $coreECTS + $electiveECTS;
    $ectsNeeded    = max(0, $ectsTarget - $coreECTS);

    if ($hasEctsTarget) {
        $pctCore     = $ectsTarget > 0 ? min(100, round(($coreECTS / $ectsTarget) * 100)) : 0;
        $pctElective = $ectsTarget > 0 ? min(100 - $pctCore, round(($electiveECTS / $ectsTarget) * 100)) : 0;

        echo '<div id="ectsProgress_' . $windowID . '" class="mb-4 p-3 bg-gray-50 rounded border">';
        echo '<div class="flex justify-between text-sm mb-1">';
        echo '<span>' . __('ECTS Progress') . '</span>';
        echo '<span>' . __('Total') . ': <strong class="ects-total">' . $totalECTS . '</strong> / ' . $ectsTarget . ' ECTS</span>';
        echo '</div>';
        echo '<div style="background:#E5E7EB;border-radius:4px;height:10px;overflow:hidden;display:flex">';
        echo '<div class="ects-bar-core" style="background:#059669;width:' . $pctCore . '%;height:100%;transition:width 0.3s" title="' . __('Core') . ': ' . $coreECTS . ' ECTS"></div>';
        echo '<div class="ects-bar-elective" style="background:#3B82F6;width:' . $pctElective . '%;height:100%;transition:width 0.3s" title="' . __('Electives') . '"></div>';
        echo '</div>';
        echo '<div class="flex justify-between text-xs text-gray-500 mt-1">';
        echo '<span>' . __('Core') . ': ' . $coreECTS . ' ECTS</span>';
        echo '<span>' . __('Electives') . ': <span class="ects-elective-total">' . $electiveECTS . '</span> / ' . $ectsNeeded . ' ECTS ' . __('needed') . '</span>';
        echo '</div>';
        echo '</div>';
    }

    // --- Select More Electives ---
    $ectsReached = $hasEctsTarget && ($coreECTS + $electiveECTS) >= $ectsTarget;
    $canSelect = $currentCount < (int) $window['maxElectives'] && !$ectsReached;

    if ($canSelect) {
        $electives = $gateway->getElectiveCourses($programme, $termID);

        if (empty($electives)) {
            echo '<p class="text-gray-500 text-sm">' . __('No elective courses available for this term.') . '</p>';
        } else {
            $selectedClassIDs = array_column(array_filter($mySelections, fn($s) => in_array($s['status'], ['Pending', 'Approved'])), 'gibbonCourseClassID');

            $form = Form::create('selectElectives_' . $windowID, $session->get('absoluteURL') . '/modules/Student Dashboard/elective_selectProcess.php');
            $form->addHiddenValue('address', $session->get('address'));
            $form->addHiddenValue('studentDashboardCourseSelectionWindowID', $windowID);

            $remainingSlots = (int) $window['maxElectives'] - $currentCount;
            $form->addRow()->addContent('<p class="text-sm mb-2"><strong>' . __('Available Electives') . '</strong> — ' . __('you can select') . ' ' . $remainingSlots . ' ' . __('more') . ':</p>');

            foreach ($electives as $elective) {
                if (in_array($elective['gibbonCourseClassID'], $selectedClassIDs)) continue;

                $isFull = ($elective['enrolmentMax'] && $elective['currentEnrolment'] >= $elective['enrolmentMax']);
                $capacityText = $elective['enrolmentMax']
                    ? $elective['currentEnrolment'] . '/' . $elective['enrolmentMax']
                    : $elective['currentEnrolment'] . '/∞';

                $ectsText = $elective['ects'] !== null ? ' — ' . (float) $elective['ects'] . ' ECTS' : '';
                $label = $elective['courseShort'] . ' — ' . $elective['courseName'] . ' (' . $elective['className'] . ')' . $ectsText . ' [' . $capacityText . ']';

                if ($isFull) {
                    $label .= ' — ' . __('FULL');
                }

                $row = $form->addRow();
                    $checkbox = $row->addCheckbox('electives[]')
                        ->setValue($elective['gibbonCourseClassID'])
                        ->description($label);

                if ($isFull) {
                    $checkbox->disabled();
                }
            }

            $row = $form->addRow();
                $row->addSubmit(__('Submit Selections'));

            echo $form->getOutput();

            // Build ECTS map for JS live update
            if ($hasEctsTarget) {
                $ectsMap = [];
                foreach ($electives as $el) {
                    if (!in_array($el['gibbonCourseClassID'], $selectedClassIDs) && $el['ects'] !== null) {
                        $ectsMap[$el['gibbonCourseClassID']] = (float) $el['ects'];
                    }
                }
                echo '<script>
(function() {
    var ectsMap = ' . json_encode($ectsMap) . ';
    var coreECTS = ' . $coreECTS . ';
    var savedElectiveECTS = ' . $electiveECTS . ';
    var ectsTarget = ' . $ectsTarget . ';
    var ectsNeeded = ' . $ectsNeeded . ';
    var progressEl = document.getElementById("ectsProgress_' . $windowID . '");
    if (!progressEl) return;

    var form = document.getElementById("selectElectives_' . $windowID . '");
    if (!form) return;

    var checkboxes = form.querySelectorAll("input[name=\'electives[]\']");

    function update() {
        var pendingECTS = 0;
        checkboxes.forEach(function(cb) {
            if (cb.checked && ectsMap[cb.value]) pendingECTS += ectsMap[cb.value];
        });
        var electiveTotal = savedElectiveECTS + pendingECTS;
        var grandTotal = coreECTS + electiveTotal;
        var ectsRemaining = ectsTarget - grandTotal;
        var pctCore = ectsTarget > 0 ? Math.min(100, Math.round((coreECTS / ectsTarget) * 100)) : 0;
        var pctElective = ectsTarget > 0 ? Math.min(100 - pctCore, Math.round((electiveTotal / ectsTarget) * 100)) : 0;

        progressEl.querySelector(".ects-total").textContent = grandTotal;
        progressEl.querySelector(".ects-elective-total").textContent = electiveTotal;
        progressEl.querySelector(".ects-bar-elective").style.width = pctElective + "%";

        if (grandTotal >= ectsTarget) {
            progressEl.querySelector(".ects-bar-elective").style.background = "#059669";
        } else {
            progressEl.querySelector(".ects-bar-elective").style.background = "#3B82F6";
        }

        // Disable unchecked checkboxes that would exceed the ECTS target
        checkboxes.forEach(function(cb) {
            if (cb.checked) {
                cb.disabled = false;
                return;
            }
            var cbEcts = ectsMap[cb.value] || 0;
            if (cbEcts > ectsRemaining) {
                cb.disabled = true;
                cb.closest("tr, div.standardWidth, .row")?.classList.add("opacity-50");
            } else {
                cb.disabled = false;
                cb.closest("tr, div.standardWidth, .row")?.classList.remove("opacity-50");
            }
        });
    }

    checkboxes.forEach(function(cb) { cb.addEventListener("change", update); });
    update();
})();
</script>';
            }
        }
    } else {
        if ($ectsReached) {
            echo '<p class="text-sm text-green-600">' . __('You have reached the ECTS credit target. No further electives can be selected.') . '</p>';
        } else {
            echo '<p class="text-sm text-green-600">' . __('You have selected the maximum number of electives for this term.') . '</p>';
        }
    }

    echo '</div>';
}
