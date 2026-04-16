<?php
/*
Admissions Pipeline — index.php
Module entry point. Redirects to the lead list.
*/

header('Location: ' . $session->get('absoluteURL') . '/index.php?q=/modules/Admissions Pipeline/leads_manage.php');
exit;
