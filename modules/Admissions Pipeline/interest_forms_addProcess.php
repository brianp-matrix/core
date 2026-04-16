<?php
/*
Admissions Pipeline — interest_forms_addProcess.php
Creates a gibbonForm with type='Interest' and stores config.
*/

use Gibbon\Data\Validator;

require __DIR__ . '/../../gibbon.php';

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/interest_forms_add.php';

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/interest_forms.php')) {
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
    $gibbonFormID = $pdo->insert(
        "INSERT INTO gibbonForm (name, description, type, active, public, config)
         VALUES (:name, :description, 'Interest', :active, :public, :config)",
        [
            'name'        => $post['name'],
            'description' => $post['description'],
            'active'      => $post['active'] ?: 'Y',
            'public'      => $post['public'] ?: 'Y',
            'config'      => $config,
        ]
    );
} catch (\Exception $e) {
    header("Location: $URL&return=error2"); exit;
}

$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/interest_forms.php&return=success0';
header("Location: $URL");
exit;
