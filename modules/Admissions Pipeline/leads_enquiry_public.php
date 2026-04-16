<?php
/*
Admissions Pipeline — leads_enquiry_public.php
Public-facing web enquiry form. No Gibbon login required.
Embed via iframe or link to directly from the institution website.

URL: /modules/Admissions Pipeline/leads_enquiry_public.php
*/

// Minimal bootstrap — we only need the DB connection and session for settings.
// Do NOT call isModuleAccessible() — this is intentionally public.

// If accessed directly (not through index.php), bootstrap Gibbon
if (!isset($container)) {
    $gibbonRoot = realpath(__DIR__ . '/../../');
    require $gibbonRoot . '/gibbon.php';
    $session = $container->get('session');
}

$pdo = $container->get('db');
$settingGateway = $container->get(\Gibbon\Domain\System\SettingGateway::class);
$intro = $settingGateway->getSettingByScope('Admissions Pipeline', 'enquiryFormIntro')
    ?: 'Thank you for your interest. Please complete the form below and a member of our admissions team will be in touch.';

$programmeOptions = \Gibbon\Module\AdmissionsPipeline\ProgrammeHelper::getOptions(
    $pdo,
    $settingGateway->getSettingByScope('Admissions Pipeline', 'pipelineProgrammes') ?: '',
    $pdo->selectOne("SELECT gibbonSchoolYearID FROM gibbonSchoolYear WHERE status='Current'") ?: null
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'leads_enquiry_publicProcess.php';
    exit;
}

?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Enquiry Form</title>
<style>
  * { box-sizing:border-box; }
  body { font-family: system-ui, sans-serif; max-width:560px; margin:40px auto; padding:0 20px; color:#1f2937; }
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
<p class="intro"><?= htmlspecialchars($intro) ?></p>
<form method="POST" action="">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(bin2hex(random_bytes(16))) ?>">

  <label>First / preferred name <span class="required">*</span></label>
  <input type="text" name="preferredName" required maxlength="60" value="<?= htmlspecialchars($_POST['preferredName'] ?? '') ?>">

  <label>Surname <span class="required">*</span></label>
  <input type="text" name="surname" required maxlength="60" value="<?= htmlspecialchars($_POST['surname'] ?? '') ?>">

  <label>Email address <span class="required">*</span></label>
  <input type="email" name="email" required maxlength="75" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

  <label>Phone number</label>
  <input type="tel" name="phone" maxlength="30" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">

  <label>Programme of interest</label>
  <select name="programme">
    <option value="">-- Select --</option>
    <?php foreach ($programmeOptions as $prog): ?>
    <option value="<?= htmlspecialchars($prog) ?>"<?= ($_POST['programme'] ?? '') === $prog ? ' selected' : '' ?>><?= htmlspecialchars($prog) ?></option>
    <?php endforeach; ?>
  </select>

  <label>Message</label>
  <textarea name="message" rows="4"><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>

  <button type="submit" class="btn">Submit enquiry</button>
</form>
</body>
</html>
