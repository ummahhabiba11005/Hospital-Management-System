<?php
session_start();

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Check Admin role
$role = strtolower(trim($_SESSION["role"] ?? ""));

if (!in_array($role, ["admin", "administrator"], true)) {
    header("Location: login.php");
    exit;
}

// Database connection
require_once __DIR__ . "/config/database.php";

try {

    // Hospital Statistics
    $patients = $conn->query(
        "SELECT COUNT(*) FROM patients"
    )->fetchColumn();

    $doctors = $conn->query(
        "SELECT COUNT(*) FROM doctors"
    )->fetchColumn();

    $departments = $conn->query(
        "SELECT COUNT(*) FROM departments"
    )->fetchColumn();

    $appointments = $conn->query(
        "SELECT COUNT(*) FROM appointments"
    )->fetchColumn();

    $bills = $conn->query(
        "SELECT COUNT(*) FROM bills"
    )->fetchColumn();

    $payments = $conn->query(
        "SELECT COUNT(*) FROM payments"
    )->fetchColumn();

    // Financial Statistics
    $totalBillAmount = $conn->query(
        "SELECT COALESCE(SUM(total_amount), 0) FROM bills"
    )->fetchColumn();

    $totalPayments = $conn->query(
        "SELECT COALESCE(SUM(amount), 0) FROM payments"
    )->fetchColumn();

    $unpaidBills = $conn->query(
        "SELECT COUNT(*) FROM bills WHERE status != 'Paid'"
    )->fetchColumn();

    $remainingAmount = (float)$totalBillAmount - (float)$totalPayments;

} catch (PDOException $e) {

    die("Database Error: " . htmlspecialchars($e->getMessage()));
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Hospital Reports</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f7fb;
    color: #263445;
}

.sidebar {
    width: 250px;
    height: 100vh;
    background: #123b55;
    color: white;
    position: fixed;
    padding: 25px 15px;
    overflow-y: auto;
}

.sidebar h2 {
    text-align: center;
    margin-bottom: 35px;
    font-size: 21px;
}

.sidebar a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 13px 15px;
    margin-bottom: 7px;
    border-radius: 6px;
    font-size: 14px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #246080;
}

.main {
    margin-left: 250px;
    padding: 30px;
}

.topbar {
    background: white;
    padding: 22px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.topbar h1 {
    color: #123b55;
    font-size: 25px;
    margin-bottom: 8px;
}

.topbar p {
    color: #667788;
    font-size: 14px;
}

.section-title {
    color: #123b55;
    margin: 25px 0 20px;
    font-size: 21px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    border-left: 5px solid #246080;
}

.card h3 {
    color: #667788;
    font-size: 15px;
    margin-bottom: 15px;
}

.card h1 {
    color: #123b55;
    font-size: 28px;
    overflow-wrap: anywhere;
}

.summary {
    background: white;
    padding: 25px;
    margin-top: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.summary h2 {
    color: #123b55;
    margin-bottom: 15px;
}

.summary p {
    color: #667788;
    line-height: 1.8;
    font-size: 14px;
}

@media(max-width: 750px) {

    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .main {
        margin-left: 0;
        padding: 15px;
    }
}

</style>
<link rel="stylesheet" href="css/style.css">
</head>

<body>

<div class="sidebar">

    <h2>Hospital System</h2>

    <a href="admin/dashboard.php">Dashboard</a>
    <a href="admin/patients.php">Patients</a>
    <a href="admin/doctors.php">Doctors</a>
    <a href="admin/departments.php">Departments</a>
    <a href="admin/appointments.php">Appointments</a>
    <a href="users.php">Users</a>
    <a href="roles.php">Roles</a>
    <a href="activity_logs.php">Activity Logs</a>
    <a href="reports.php" class="active">Reports</a>
    <a href="settings.php">Settings</a>
    <a href="register.php">Register User</a>
    <a href="logout.php">Logout</a>

</div>

<div class="main">

    <div class="topbar">
        <h1>Hospital Reports</h1>
        <p>Hospital Management System - Reports Overview</p>
    </div>

    <h2 class="section-title">Hospital Statistics</h2>

    <div class="cards">

        <div class="card">
            <h3>Total Patients</h3>
            <h1><?php echo htmlspecialchars((string)$patients); ?></h1>
        </div>

        <div class="card">
            <h3>Total Doctors</h3>
            <h1><?php echo htmlspecialchars((string)$doctors); ?></h1>
        </div>

        <div class="card">
            <h3>Total Departments</h3>
            <h1><?php echo htmlspecialchars((string)$departments); ?></h1>
        </div>

        <div class="card">
            <h3>Total Appointments</h3>
            <h1><?php echo htmlspecialchars((string)$appointments); ?></h1>
        </div>

        <div class="card">
            <h3>Total Bills</h3>
            <h1><?php echo htmlspecialchars((string)$bills); ?></h1>
        </div>

        <div class="card">
            <h3>Total Payments</h3>
            <h1><?php echo htmlspecialchars((string)$payments); ?></h1>
        </div>

    </div>

    <h2 class="section-title">Financial Reports</h2>

    <div class="cards">

        <div class="card">
            <h3>Total Bill Amount</h3>
            <h1>Rs. <?php echo number_format((float)$totalBillAmount, 2); ?></h1>
        </div>

        <div class="card">
            <h3>Payments Received</h3>
            <h1>Rs. <?php echo number_format((float)$totalPayments, 2); ?></h1>
        </div>

        <div class="card">
            <h3>Remaining Amount</h3>
            <h1>Rs. <?php echo number_format($remainingAmount, 2); ?></h1>
        </div>

        <div class="card">
            <h3>Unpaid Bills</h3>
            <h1><?php echo htmlspecialchars((string)$unpaidBills); ?></h1>
        </div>

    </div>

    <div class="summary">

        <h2>Hospital Overview</h2>

        <p>
            This report provides an overview of hospital activities.
            It displays patients, doctors, departments, appointments,
            bills and payments recorded in the database.
        </p>

        <p>
            Financial reports show total bill amount, payments received,
            remaining amount and unpaid bills.
        </p>

    </div>

</div>

</body>
</html>
