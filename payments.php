<?php
session_start();

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Check Billing Staff role
$role = strtolower(trim($_SESSION["role"] ?? ""));

if (!in_array($role, [
    "billing staff",
    "billing_staff",
    "billing",
    "billing-staff"
], true)) {
    header("Location: login.php");
    exit;
}

// Redirect to actual Payments Management page
header("Location: billing/payments.php");
exit;
?>
