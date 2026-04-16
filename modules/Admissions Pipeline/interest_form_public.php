<?php
/*
Admissions Pipeline — interest_form_public.php
Public-facing interest form. No Gibbon login required.
Takes gibbonFormID as URL param and renders the configured form.
*/

if (!isset($container)) {
    $gibbonRoot = realpath(__DIR__ . '/../../');
    require $gibbonRoot . '/gibbon.php';
    $session = $container->get('session');
}

$pdo = $container->get('db');
$settingGateway = $container->get(\Gibbon\Domain\System\SettingGateway::class);

$gibbonFormID = intval($_GET['gibbonFormID'] ?? $_POST['gibbonFormID'] ?? 0);

// Load the interest form
$interestForm = $pdo->selectOne(
    "SELECT * FROM gibbonForm WHERE gibbonFormID = :id AND type = 'Interest' AND active = 'Y'",
    ['id' => $gibbonFormID]
);

if (empty($interestForm)) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><head><title>Form not found</title></head><body style="font-family:system-ui,sans-serif;max-width:480px;margin:80px auto;text-align:center"><h2>Form not available</h2><p>This interest form is not currently active or does not exist.</p></body></html>';
    exit;
}

$config = json_decode($interestForm['config'] ?? '{}', true) ?: [];

$introText = $config['introText']
    ?? $settingGateway->getSettingByScope('Admissions Pipeline', 'enquiryFormIntro')
    ?: 'Thank you for your interest. Please complete the form below and a member of our admissions team will be in touch.';

$collectPhone       = ($config['collectPhone'] ?? 'Y') === 'Y';
$collectDOB         = ($config['collectDOB'] ?? 'N') === 'Y';
$collectNationality = ($config['collectNationality'] ?? 'N') === 'Y';
$collectMessage     = ($config['collectMessage'] ?? 'Y') === 'Y';
$fixedProgramme     = $config['programme'] ?? '';

// Load programme options only if not fixed to one
$programmeOptions = [];
if (empty($fixedProgramme)) {
    $programmeOptions = \Gibbon\Module\AdmissionsPipeline\ProgrammeHelper::getOptions(
        $pdo,
        $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '',
        $pdo->selectOne("SELECT gibbonSchoolYearID FROM gibbonSchoolYear WHERE status='Current'") ?: null
    );
}

// Handle POST submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'interest_form_publicProcess.php';
    exit;
}

$orgName = $session->get('organisationName') ?: '';

?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($interestForm['name']) ?> — <?= htmlspecialchars($orgName) ?></title>
<style>
  * { box-sizing:border-box; }
  body { font-family: system-ui, sans-serif; max-width:560px; margin:40px auto; padding:0 20px; color:#1f2937; }
  h2 { font-size:1.3em; margin-bottom:4px; }
  label { display:block; font-size:14px; font-weight:500; margin-bottom:4px; margin-top:16px; }
  input, select, textarea { width:100%; padding:8px 10px; border:1px solid #d1d5db; border-radius:6px; font-size:14px; }
  textarea { resize:vertical; }
  .required { color:#dc2626; }
  .btn { margin-top:24px; width:100%; padding:10px; background:#1d4ed8; color:#fff; font-size:15px; font-weight:500; border:none; border-radius:6px; cursor:pointer; }
  .btn:hover { background:#1e40af; }
  .intro { font-size:14px; color:#4b5563; margin-bottom:8px; }
  .error { color:#dc2626; font-size:13px; margin-top:4px; }
</style>
</head>
<body>
<h2><?= htmlspecialchars($interestForm['name']) ?></h2>
<p class="intro"><?= htmlspecialchars($introText) ?></p>

<form method="POST" action="">
  <input type="hidden" name="gibbonFormID" value="<?= $gibbonFormID ?>">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bin2hex(random_bytes(16))) ?>">
  <!-- Honeypot -->
  <div style="display:none"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>

  <label>First / preferred name <span class="required">*</span></label>
  <input type="text" name="preferredName" required maxlength="60" value="<?= htmlspecialchars($_POST['preferredName'] ?? '') ?>">

  <label>Surname <span class="required">*</span></label>
  <input type="text" name="surname" required maxlength="60" value="<?= htmlspecialchars($_POST['surname'] ?? '') ?>">

  <label>Email address <span class="required">*</span></label>
  <input type="email" name="email" required maxlength="75" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

<?php if ($collectPhone): ?>
  <label>Phone number</label>
  <input type="tel" name="phone" maxlength="30" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
<?php endif; ?>

<?php if ($collectDOB): ?>
  <label>Date of birth</label>
  <input type="date" name="dateOfBirth" value="<?= htmlspecialchars($_POST['dateOfBirth'] ?? '') ?>">
<?php endif; ?>

<?php if ($collectNationality): ?>
  <label>Nationality</label>
  <input type="text" name="nationality" maxlength="60" value="<?= htmlspecialchars($_POST['nationality'] ?? '') ?>">
<?php endif; ?>

<?php if (!empty($fixedProgramme)): ?>
  <input type="hidden" name="programme" value="<?= htmlspecialchars($fixedProgramme) ?>">
<?php elseif (!empty($programmeOptions)): ?>
  <label>Programme of interest</label>
  <select name="programme">
    <option value="">-- Select --</option>
    <?php foreach ($programmeOptions as $prog): ?>
    <option value="<?= htmlspecialchars($prog) ?>"<?= ($_POST['programme'] ?? '') === $prog ? ' selected' : '' ?>><?= htmlspecialchars($prog) ?></option>
    <?php endforeach; ?>
  </select>
<?php endif; ?>

<?php if ($collectMessage): ?>
  <label>Message</label>
  <textarea name="message" rows="4"><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
<?php endif; ?>

  <button type="submit" class="btn">Register Interest</button>
</form>
</body>
</html>
