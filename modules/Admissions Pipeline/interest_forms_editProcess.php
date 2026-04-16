<?php
/*
Admissions Pipeline — interest_forms_editProcess.php
*/

use Gibbon\Data\Validator;

require __DIR__ . '/../../gibbon.php';

$gibbonFormID = intval($_POST['gibbonFormID'] ?? 0);
$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/interest_forms_edit.php&gibbonFormID=' . $gibbonFormID;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/interest_forms.php') || !$gibbonFormID) {
    header("Location: $URL&return=error0"); exit;
}

$validator = $container->get(Validator::class);
$post = $validator->sanitize($_POST, [
    'name'              => 'string',
    'description'       => 'string',
    'active'            => 'string',
    'public'            => 'string',
    'programme'         => 'string',
    'sourceLabel'       => 'string',
    'introText'         => 'string',
    'collectPhone'      => 'string',
    'collectDOB'        => 'string',
    'collectNationality'=> 'string',
    'collectMessage'    => 'string',
]);

if (empty($post['name'])) {
    header("Location: $URL&return=error1"); exit;
}

$config = json_encode([
    'programme'          => $post['programme'],
    'sourceLabel'        => $post['sourceLabel'],
    'introText'          => $post['introText'],
    'collectPhone'       => $post['collectPhone'] ?: 'Y',
    'collectDOB'         => $post['collectDOB'] ?: 'N',
    'collectNationality' => $post['collectNationality'] ?: 'N',
    'collectMessage'     => $post['collectMessage'] ?: 'Y',
]);

try {
    $pdo->update(
        "UPDATE gibbonForm SET name = :name, description = :description, active = :active, public = :public, config = :config
         WHERE gibbonFormID = :gibbonFormID AND type = 'Interest'",
        [
            'name'        => $post['name'],
            'description' => $post['description'],
            'active'      => $post['active'] ?: 'Y',
            'public'      => $post['public'] ?: 'Y',
            'config'      => $config,
            'gibbonFormID'=> $gibbonFormID,
        ]
    );
} catch (\Exception $e) {
    header("Location: $URL&return=error2"); exit;
}

header("Location: $URL&return=success0");
exit;
