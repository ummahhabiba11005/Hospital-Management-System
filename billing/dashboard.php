<?php
session_start();

require_once __DIR__ . "/../config/database.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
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
    header("Location: ../login.php");
    exit;
}

// Dashboard statistics
$bills = $conn->query(
    "SELECT COUNT(*) FROM bills"
)->fetchColumn();

$payments = $conn->query(
    "SELECT COUNT(*) FROM payments"
)->fetchColumn();

$totalAmount = $conn->query(
    "SELECT COALESCE(SUM(total_amount), 0) FROM bills"
)->fetchColumn();

$paidAmount = $conn->query(
    "SELECT COALESCE(SUM(amount), 0) FROM payments"
)->fetchColumn();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Billing Dashboard</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f1f5f9;
        }

        .sidebar {
            width: 240px;
            height: 100vh;
            background: #123b65;
            color: white;
            position: fixed;
            padding: 25px 15px;
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 14px;
            margin: 8px 0;
            border-radius: 5px;
        }

        .sidebar a:hover {
            background: #2563a6;
        }

        .main {
            margin-left: 240px;
            padding: 30px;
        }

        .header {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 8px #00000010;
        }

        .card h3 {
            color: #64748b;
            margin-bottom: 15px;
        }

        .card p {
            font-size: 28px;
            font-weight: bold;
            color: #123b65;
        }
    </style>

    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="sidebar">
    <h2>Billing Panel</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="bills.php">Bills</a>
    <a href="payments.php">Payments</a>
    <a href="../patients.php">Patients</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="main">

    <div class="header">
        <h2>Billing Dashboard</h2>

        <p>
            Welcome,
            <?php echo htmlspecialchars($_SESSION["name"] ?? "User"); ?>
        </p>
    </div>

    <div class="cards">

        <div class="card">
            <h3>Total Bills</h3>
            <p><?php echo $bills; ?></p>
        </div>

        <div class="card">
            <h3>Total Payments</h3>
            <p><?php echo $payments; ?></p>
        </div>

        <div class="card">
            <h3>Total Bill Amount</h3>
            <p>Rs. <?php echo number_format((float)$totalAmount, 2); ?></p>
        </div>

        <div class="card">
            <h3>Total Received</h3>
            <p>Rs. <?php echo number_format((float)$paidAmount, 2); ?></p>
        </div>

    </div>

</div>

</body>
</html>
