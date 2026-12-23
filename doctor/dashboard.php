<?php
session_start();

require_once __DIR__ . "/../config/database.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

// Check doctor role
$role = strtolower(trim($_SESSION["role"] ?? ""));

if ($role !== "doctor") {
    header("Location: ../login.php");
    exit;
}

// Dashboard statistics
$appointments = $conn->query(
    "SELECT COUNT(*) FROM appointments"
)->fetchColumn();

$patients = $conn->query(
    "SELECT COUNT(*) FROM patients"
)->fetchColumn();

$records = $conn->query(
    "SELECT COUNT(*) FROM medical_records"
)->fetchColumn();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Doctor Dashboard</title>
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
            font-size: 30px;
            font-weight: bold;
            color: #123b65;
        }
    </style>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="sidebar">
    <h2>Doctor Panel</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="appointments.php">Appointments</a>
    <a href="patients.php">My Patients</a>
    <a href="medical_records.php">Medical Records</a>
    <a href="treatments.php">Treatments</a>
    <a href="../logout.php">Logout</a>

</div>

<div class="main">

    <div class="header">
        <h2>Doctor Dashboard</h2>
        <p>Welcome, <?php echo htmlspecialchars($_SESSION["name"] ?? "Doctor"); ?></p>
    </div>

    <div class="cards">

        <div class="card">
            <h3>Total Appointments</h3>
            <p><?php echo $appointments; ?></p>
        </div>

        <div class="card">
            <h3>Total Patients</h3>
            <p><?php echo $patients; ?></p>
        </div>

        <div class="card">
            <h3>Medical Records</h3>
            <p><?php echo $records; ?></p>
        </div>

    </div>

</div>

</body>
</html>
