<?php
session_start();

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Get user role
$role = strtolower(trim($_SESSION["role"] ?? ""));

// Redirect according to role
if (in_array($role, ["admin", "administrator"])) {

    header("Location: admin/dashboard.php");
    exit;

} elseif ($role === "receptionist") {

    header("Location: receptionist/dashboard.php");
    exit;

} elseif ($role === "doctor") {

    header("Location: doctor/dashboard.php");
    exit;

} elseif (in_array($role, ["billing staff", "billing_staff", "billing"])) {

    header("Location: billing/dashboard.php");
    exit;

} else {

    header("Location: login.php");
    exit;
}
