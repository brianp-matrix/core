<?php
/*
Admissions Pipeline — interest_forms_deleteProcess.php
Deactivates an interest form (soft delete).
*/

require __DIR__ . '/../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/interest_forms.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/interest_forms.php')) {
    header("Location: $URL&return=error0"); exit;
}

$gibbonFormID = intval($_POST['gibbonFormID'] ?? 0);

if (!$gibbonFormID) {
    header("Location: $URL&return=error1"); exit;
}

try {
    $pdo->update(
        "UPDATE gibbonForm SET active = 'N' WHERE gibbonFormID = :id AND type = 'Interest'",
        ['id' => $gibbonFormID]
    );
} catch (\Exception $e) {
    header("Location: $URL&return=error2"); exit;
}

header("Location: $URL&return=success0");
exit;
