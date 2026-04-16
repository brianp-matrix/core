<?php
/*
Payments module — manifest.php
Programme-based fee management with Stripe integration and staged payments.
*/

$name        = 'Payments';
$description = 'Manage programme fees, instalment plans, and Stripe payments for student enrolment.';
$entryURL    = 'payments_manage.php';
$type        = 'Additional';
$category    = 'Other';
$version     = '1.1.00';
$author      = 'Matrix Internet';
$url         = 'https://matrixinternet.ie';

$actionRows = [];

// --- Fee management ---

$actionRows[] = [
    'name'                      => 'Manage Programme Fees',
    'precedence'                => 0,
    'category'                  => 'Fees',
    'description'               => 'Set tuition fees for each programme type.',
    'URLList'                   => 'fee_manage.php,fee_manage_add.php,fee_manage_addProcess.php,fee_manage_edit.php,fee_manage_editProcess.php,fee_manage_delete.php,fee_manage_deleteProcess.php',
    'entryURL'                  => 'fee_manage.php',
    'entrySidebar'              => 'Y',
    'menuShow'                  => 'Y',
    'defaultPermissionAdmin'    => 'Y',
    'defaultPermissionTeacher'  => 'N',
    'defaultPermissionStudent'  => 'N',
    'defaultPermissionParent'   => 'N',
    'defaultPermissionSupport'  => 'N',
    'categoryPermissionStaff'   => 'Y',
    'categoryPermissionStudent' => 'N',
    'categoryPermissionParent'  => 'N',
    'categoryPermissionOther'   => 'N',
];

// --- Payment plans ---

$actionRows[] = [
    'name'                      => 'Manage Payment Plans',
    'precedence'                => 0,
    'category'                  => 'Fees',
    'description'               => 'Configure instalment stages and due dates for each programme.',
    'URLList'                   => 'plan_manage.php,plan_manage_add.php,plan_manage_addProcess.php,plan_manage_edit.php,plan_manage_editProcess.php,plan_manage_delete.php,plan_manage_deleteProcess.php',
    'entryURL'                  => 'plan_manage.php',
    'entrySidebar'              => 'Y',
    'menuShow'                  => 'Y',
    'defaultPermissionAdmin'    => 'Y',
    'defaultPermissionTeacher'  => 'N',
    'defaultPermissionStudent'  => 'N',
    'defaultPermissionParent'   => 'N',
    'defaultPermissionSupport'  => 'N',
    'categoryPermissionStaff'   => 'Y',
    'categoryPermissionStudent' => 'N',
    'categoryPermissionParent'  => 'N',
    'categoryPermissionOther'   => 'N',
];

// --- Payments admin ---

$actionRows[] = [
    'name'                      => 'Manage Payments',
    'precedence'                => 0,
    'category'                  => 'Payments',
    'description'               => 'View and manage all student payments, outstanding balances, and payment history.',
    'URLList'                   => 'payments_manage.php,payment_student.php,payment_record.php,payment_recordProcess.php,payment_refundProcess.php,payment_assignProcess.php',
    'entryURL'                  => 'payments_manage.php',
    'entrySidebar'              => 'Y',
    'menuShow'                  => 'Y',
    'defaultPermissionAdmin'    => 'Y',
    'defaultPermissionTeacher'  => 'N',
    'defaultPermissionStudent'  => 'N',
    'defaultPermissionParent'   => 'N',
    'defaultPermissionSupport'  => 'Y',
    'categoryPermissionStaff'   => 'Y',
    'categoryPermissionStudent' => 'N',
    'categoryPermissionParent'  => 'N',
    'categoryPermissionOther'   => 'N',
];

// --- Student self-service ---

$actionRows[] = [
    'name'                      => 'My Payments',
    'precedence'                => 0,
    'category'                  => 'Payments',
    'description'               => 'View payment schedule and pay outstanding instalments via Stripe.',
    'URLList'                   => 'my_payments.php,payment_checkout.php,payment_success.php,payment_cancel.php,my_payments_bankTransferProcess.php',
    'entryURL'                  => 'my_payments.php',
    'entrySidebar'              => 'N',
    'menuShow'                  => 'Y',
    'defaultPermissionAdmin'    => 'Y',
    'defaultPermissionTeacher'  => 'N',
    'defaultPermissionStudent'  => 'Y',
    'defaultPermissionParent'   => 'Y',
    'defaultPermissionSupport'  => 'N',
    'categoryPermissionStaff'   => 'Y',
    'categoryPermissionStudent' => 'Y',
    'categoryPermissionParent'  => 'Y',
    'categoryPermissionOther'   => 'N',
];

// --- Company management ---

$actionRows[] = [
    'name'                      => 'Manage Companies',
    'precedence'                => 0,
    'category'                  => 'Companies',
    'description'               => 'Manage company/organisation billing accounts and student assignments.',
    'URLList'                   => 'company_manage.php,company_manage_add.php,company_manage_addProcess.php,company_manage_edit.php,company_manage_editProcess.php,company_manage_delete.php,company_manage_deleteProcess.php,company_view.php,company_student_addProcess.php,company_student_removeProcess.php',
    'entryURL'                  => 'company_manage.php',
    'entrySidebar'              => 'Y',
    'menuShow'                  => 'Y',
    'defaultPermissionAdmin'    => 'Y',
    'defaultPermissionTeacher'  => 'N',
    'defaultPermissionStudent'  => 'N',
    'defaultPermissionParent'   => 'N',
    'defaultPermissionSupport'  => 'Y',
    'categoryPermissionStaff'   => 'Y',
    'categoryPermissionStudent' => 'N',
    'categoryPermissionParent'  => 'N',
    'categoryPermissionOther'   => 'N',
];

// --- Settings ---

$actionRows[] = [
    'name'                      => 'Payment Settings',
    'precedence'                => 0,
    'category'                  => 'Settings',
    'description'               => 'Configure Stripe API keys, currency, and payment options.',
    'URLList'                   => 'payment_settings.php,payment_settingsProcess.php',
    'entryURL'                  => 'payment_settings.php',
    'entrySidebar'              => 'Y',
    'menuShow'                  => 'Y',
    'defaultPermissionAdmin'    => 'Y',
    'defaultPermissionTeacher'  => 'N',
    'defaultPermissionStudent'  => 'N',
    'defaultPermissionParent'   => 'N',
    'defaultPermissionSupport'  => 'N',
    'categoryPermissionStaff'   => 'Y',
    'categoryPermissionStudent' => 'N',
    'categoryPermissionParent'  => 'N',
    'categoryPermissionOther'   => 'N',
];
