<?php
/*
Admissions Pipeline — eligibility_check_public.php
Public-facing eligibility self-assessment page.
Accessed via token from the applicant's tracking email.
*/

if (!isset($container)) {
    $gibbonRoot = realpath(__DIR__ . '/../../');
    require $gibbonRoot . '/gibbon.php';
    $session = $container->get('session');
}

$pdo = $container->get('db');
$settingGateway = $container->get(\Gibbon\Domain\System\SettingGateway::class);

use Gibbon\Module\AdmissionsPipeline\Domain\LeadGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\EligibilityCriteriaGateway;
use Gibbon\Module\AdmissionsPipeline\Domain\EligibilitySubmissionGateway;

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');

if (empty($token)) {
    http_response_code(400);
    echo '<!DOCTYPE html><html><head><title>Eligibility Check</title></head><body style="font-family:system-ui,sans-serif;max-width:480px;margin:80px auto;text-align:center"><h2>Invalid link</h2><p>Please use the link provided in your confirmation email.</p></body></html>';
    exit;
}

$leadGateway = $container->get(LeadGateway::class);
$lead = $leadGateway->getLeadByToken($token);

if (empty($lead)) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><head><title>Eligibility Check</title></head><body style="font-family:system-ui,sans-serif;max-width:480px;margin:80px auto;text-align:center"><h2>Record not found</h2><p>We could not find your application. Please contact admissions.</p></body></html>';
    exit;
}

$leadID    = $lead['admissionsPipelineLeadID'];
$programme = $lead['programmeInterest'] ?? '';

// Check if already assessed
$submissionGateway = $container->get(EligibilitySubmissionGateway::class);
$existing = $submissionGateway->getLatestByLead($leadID);

if (!empty($existing) && in_array($existing['result'], ['Eligible', 'Ineligible'])) {
    $isEligible = $existing['result'] === 'Eligible';
    $orgName = $session->get('organisationName') ?: '';
    ?><!DOCTYPE html>
    <html lang="en">
    <head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Eligibility Result — <?= htmlspecialchars($orgName) ?></title>
    <style>body{font-family:system-ui,sans-serif;max-width:480px;margin:80px auto;padding:0 20px;text-align:center;color:#1f2937} a{color:#2563EB} .badge{display:inline-block;padding:4px 12px;border-radius:6px;font-weight:500;font-size:14px;} .pass{background:#d1fae5;color:#065f46;} .fail{background:#fee2e2;color:#991b1b;}</style>
    </head>
    <body>
    <h2>Eligibility Check Complete</h2>
    <p>Your eligibility result: <span class="badge <?= $isEligible ? 'pass' : 'fail' ?>"><?= $isEligible ? 'Eligible' : 'Not Eligible' ?></span></p>
    <?php if ($isEligible): ?>
    <p>You may now proceed to the full application form. You will receive further instructions by email.</p>
    <?php else: ?>
    <p>Unfortunately you do not currently meet the eligibility criteria. Please contact admissions if you believe this is in error.</p>
    <?php endif; ?>
    </body></html>
    <?php
    exit;
}

// If result is pending review, show a waiting message
if (!empty($existing) && in_array($existing['result'], ['Pending', 'Review Required'])) {
    ?><!DOCTYPE html>
    <html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Eligibility Under Review</title>
    <style>body{font-family:system-ui,sans-serif;max-width:480px;margin:80px auto;padding:0 20px;text-align:center;color:#1f2937}</style>
    </head><body>
    <h2>Eligibility Under Review</h2>
    <p>Your eligibility assessment has been submitted and is being reviewed by our admissions team. We will be in touch shortly.</p>
    </body></html>
    <?php
    exit;
}

// Load active criteria for this programme
$criteriaGateway = $container->get(EligibilityCriteriaGateway::class);
$criteria = $criteriaGateway->getActiveCriteriaForProgramme($programme);

if (empty($criteria)) {
    // No criteria defined — auto-eligible
    echo '<!DOCTYPE html><html><head><title>Eligibility Check</title></head><body style="font-family:system-ui,sans-serif;max-width:480px;margin:80px auto;text-align:center"><h2>No eligibility check required</h2><p>There are no eligibility requirements for your chosen programme. You may proceed to the application.</p></body></html>';
    exit;
}

// Handle POST submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'eligibility_check_publicProcess.php';
    exit;
}

$orgName = $session->get('organisationName') ?: '';

?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Eligibility Check — <?= htmlspecialchars($orgName) ?></title>
<style>
  * { box-sizing:border-box; }
  body { font-family: system-ui, sans-serif; max-width:560px; margin:40px auto; padding:0 20px; color:#1f2937; }
  h2 { font-size:1.3em; }
  .criterion { margin-bottom:20px; padding:12px 16px; border:1px solid #e5e7eb; border-radius:8px; background:#f9fafb; }
  .criterion label { display:block; font-size:14px; font-weight:500; margin-bottom:4px; }
  .criterion .desc { font-size:13px; color:#6b7280; margin-bottom:8px; }
  input, select, textarea { width:100%; padding:8px 10px; border:1px solid #d1d5db; border-radius:6px; font-size:14px; }
  .required { color:#dc2626; }
  .btn { margin-top:24px; width:100%; padding:10px; background:#1d4ed8; color:#fff; font-size:15px; font-weight:500; border:none; border-radius:6px; cursor:pointer; }
  .btn:hover { background:#1e40af; }
  .intro { font-size:14px; color:#4b5563; margin-bottom:16px; }
</style>
</head>
<body>
<h2>Eligibility Check</h2>
<p class="intro">Please answer the following questions to check your eligibility for <?= htmlspecialchars($programme ?: 'our programmes') ?>.</p>

<form method="POST" action="">
  <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
  <input type="hidden" name="admissionsPipelineLeadID" value="<?= $leadID ?>">

<?php foreach ($criteria as $c):
    $cID = $c['admissionsPipelineEligibilityCriteriaID'];
    $req = $c['isRequired'] === 'Y';
?>
  <div class="criterion">
    <label><?= htmlspecialchars($c['name']) ?><?= $req ? ' <span class="required">*</span>' : '' ?></label>
    <?php if (!empty($c['description'])): ?>
    <div class="desc"><?= htmlspecialchars($c['description']) ?></div>
    <?php endif; ?>

    <?php
    $passValue = json_decode($c['passValue'] ?? '{}', true) ?: [];

    switch ($c['type']):
        case 'yes_no': ?>
            <select name="criteria[<?= $cID ?>]"<?= $req ? ' required' : '' ?>>
              <option value="">-- Select --</option>
              <option value="Y">Yes</option>
              <option value="N">No</option>
            </select>
        <?php break;

        case 'numeric_min':
        case 'numeric_max':
        case 'numeric_range': ?>
            <input type="number" name="criteria[<?= $cID ?>]" step="any"<?= $req ? ' required' : '' ?> placeholder="Enter a number">
        <?php break;

        case 'select_one':
            $options = $passValue['options'] ?? [];
            ?>
            <select name="criteria[<?= $cID ?>]"<?= $req ? ' required' : '' ?>>
              <option value="">-- Select --</option>
              <?php foreach ($options as $opt): ?>
              <option value="<?= htmlspecialchars($opt) ?>"><?= htmlspecialchars($opt) ?></option>
              <?php endforeach; ?>
            </select>
        <?php break;

        case 'freetext': ?>
            <textarea name="criteria[<?= $cID ?>]" rows="3"<?= $req ? ' required' : '' ?>></textarea>
        <?php break;
    endswitch; ?>
  </div>
<?php endforeach; ?>

  <button type="submit" class="btn">Check Eligibility</button>
</form>
</body>
</html>
