<?php
/*
Admissions Pipeline — eligibility_criteria_editProcess.php
*/

use Gibbon\Data\Validator;
use Gibbon\Module\AdmissionsPipeline\Domain\EligibilityCriteriaGateway;

require __DIR__ . '/../../gibbon.php';

$id  = intval($_POST['admissionsPipelineEligibilityCriteriaID'] ?? 0);
$URL = $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/eligibility_criteria_edit.php&admissionsPipelineEligibilityCriteriaID=' . $id;

if (!isActionAccessible($guid, $connection2, '/modules/Admissions Pipeline/eligibility_criteria.php') || !$id) {
    header("Location: $URL&return=error0"); exit;
}

$validator = $container->get(Validator::class);
$post = $validator->sanitize($_POST, [
    'name'         => 'string',
    'description'  => 'string',
    'type'         => 'string',
    'passValueRaw' => 'string',
    'programme'    => 'string',
    'isRequired'   => 'string',
    'active'       => 'string',
    'sortOrder'    => 'integer',
]);

if (empty($post['name']) || empty($post['type'])) {
    header("Location: $URL&return=error1"); exit;
}

$passValue = buildPassValueFromTypeAndRaw($post['type'], $post['passValueRaw']);

$gateway = $container->get(EligibilityCriteriaGateway::class);

$updated = $gateway->update($id, [
    'name'        => $post['name'],
    'description' => $post['description'],
    'type'        => $post['type'],
    'passValue'   => json_encode($passValue),
    'programme'   => $post['programme'] ?: null,
    'isRequired'  => $post['isRequired'] ?: 'Y',
    'sortOrder'   => $post['sortOrder'] ?? 0,
    'active'      => $post['active'] ?: 'Y',
]);

header("Location: $URL&return=success0");
exit;

/**
 * Convert the raw pass-value string into a structured array based on type.
 */
function buildPassValueFromTypeAndRaw(string $type, string $raw): array
{
    $raw = trim($raw);

    switch ($type) {
        case 'yes_no':
            return ['value' => strtoupper($raw) === 'N' ? 'N' : 'Y'];
        case 'numeric_min':
            return ['min' => (float) $raw];
        case 'numeric_max':
            return ['max' => (float) $raw];
        case 'numeric_range':
            $parts = array_map('trim', explode(',', $raw));
            return ['min' => (float) ($parts[0] ?? 0), 'max' => (float) ($parts[1] ?? 0)];
        case 'select_one':
            return ['options' => array_map('trim', explode(',', $raw))];
        case 'freetext':
            return [];
        default:
            return [];
    }
}
