<?php
session_start();

// Login check
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Admin and Billing Staff role check
$role = strtolower(trim($_SESSION["role"] ?? ""));

if (!in_array($role, [
    "admin",
    "administrator",
    "billing staff",
    "billing_staff",
    "billing",
    "billing-staff"
], true)) {
    header("Location: login.php");
    exit;
}

// Redirect to Billing dashboard
header("Location: billing/dashboard.php");
exit;
?>
