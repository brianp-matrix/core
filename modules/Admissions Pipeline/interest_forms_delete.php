<?php
/*
Admissions Pipeline — interest_forms_delete.php
Confirm deactivation of an interest form.
*/

use Gibbon\Forms\Prefab\DeleteForm;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/interest_forms.php')) {
    $page->addError(__('You do not have access to this action.'));
    return;
}

$gibbonFormID = $_GET['gibbonFormID'] ?? '';

$interestForm = $pdo->selectOne(
    "SELECT * FROM gibbonForm WHERE gibbonFormID = :id AND type = 'Interest'",
    ['id' => $gibbonFormID]
);

if (empty($interestForm)) {
    $page->addError(__('Interest form not found.'));
    return;
}

$form = DeleteForm::createForm(
    $session->get('absoluteURL') . '/modules/Admissions Pipeline/interest_forms_deleteProcess.php'
);
$form->addHiddenValue('gibbonFormID', $gibbonFormID);

echo $form->getOutput();
