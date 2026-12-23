<?php
session_start();

require_once __DIR__ . "/../config/database.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

// Check admin role
$role = strtolower(trim($_SESSION["role"] ?? ""));

if (!in_array($role, ["admin", "administrator"], true)) {
    header("Location: ../login.php");
    exit;
}

// Hospital statistics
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

// Financial reports
$totalBills = $conn->query(
    "SELECT COALESCE(SUM(total_amount), 0) FROM bills"
)->fetchColumn();

$totalPayments = $conn->query(
    "SELECT COALESCE(SUM(amount), 0) FROM payments"
)->fetchColumn();

$unpaidBills = $conn->query(
    "SELECT COUNT(*) FROM bills WHERE status = 'Unpaid'"
)->fetchColumn();

$remainingAmount = (float)$totalBills - (float)$totalPayments;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Reports</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #263445;
        }

        .sidebar {
            width: 230px;
            height: 100vh;
            background: #123b55;
            color: white;
            position: fixed;
            padding: 20px 15px;
            overflow-y: auto;
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 30px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 12px;
            margin-bottom: 7px;
            border-radius: 5px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #246080;
        }

        .main {
            margin-left: 230px;
            padding: 30px;
        }

        .header {
            background: white;
            padding: 22px;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        .header h1 {
            color: #123b55;
            margin-top: 0;
        }

        .header p {
            color: #667788;
        }

        .section-title {
            margin: 30px 0 18px;
            color: #123b55;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 20px;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 8px;
            border-left: 5px solid #246080;
            box-shadow: 0 2px 6px #ddd;
        }

        .card h3 {
            color: #667788;
            font-size: 15px;
            margin-top: 0;
        }

        .number {
            color: #1769aa;
            font-size: 27px;
            font-weight: bold;
            overflow-wrap: anywhere;
        }

        .money {
            color: #16804a;
        }

        @media (max-width: 750px) {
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
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="sidebar">

    <h2>Admin Panel</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="patients.php">Patients</a>
    <a href="../doctors.php">Doctors</a>
    <a href="departments.php">Departments</a>
    <a href="appointments.php">Appointments</a>
    <a href="../users.php">Users Management</a>
    <a href="../roles.php">Roles</a>
    <a href="reports.php" class="active">Reports</a>
    <a href="../activity_logs.php">Activity Logs</a>
    <a href="../settings.php">Settings</a>
    <a href="../logout.php">Logout</a>

</div>

<div class="main">

    <div class="header">
        <h1>Hospital Reports</h1>
        <p>Complete hospital statistics and financial summary.</p>
    </div>

    <h2 class="section-title">Hospital Statistics</h2>

    <div class="cards">

        <div class="card">
            <h3>Total Patients</h3>
            <div class="number"><?php echo $patients; ?></div>
        </div>

        <div class="card">
            <h3>Total Doctors</h3>
            <div class="number"><?php echo $doctors; ?></div>
        </div>

        <div class="card">
            <h3>Total Departments</h3>
            <div class="number"><?php echo $departments; ?></div>
        </div>

        <div class="card">
            <h3>Total Appointments</h3>
            <div class="number"><?php echo $appointments; ?></div>
        </div>

        <div class="card">
            <h3>Total Bills</h3>
            <div class="number"><?php echo $bills; ?></div>
        </div>

        <div class="card">
            <h3>Total Payments</h3>
            <div class="number"><?php echo $payments; ?></div>
        </div>

    </div>

    <h2 class="section-title">Financial Reports</h2>

    <div class="cards">

        <div class="card">
            <h3>Total Bill Amount</h3>
            <div class="number money">
                Rs. <?php echo number_format((float)$totalBills, 2); ?>
            </div>
        </div>

        <div class="card">
            <h3>Total Payments Received</h3>
            <div class="number money">
                Rs. <?php echo number_format((float)$totalPayments, 2); ?>
            </div>
        </div>

        <div class="card">
            <h3>Unpaid Bills</h3>
            <div class="number">
                <?php echo $unpaidBills; ?>
            </div>
        </div>

        <div class="card">
            <h3>Remaining Amount</h3>
            <div class="number money">
                Rs. <?php echo number_format($remainingAmount, 2); ?>
            </div>
        </div>

    </div>

</div>

</body>
</html>
