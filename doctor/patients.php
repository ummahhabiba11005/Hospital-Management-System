<?php
session_start();

require_once __DIR__ . "/../config/database.php";

// Login Check
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

// Doctor Access Only
$role = strtolower(trim($_SESSION["role"] ?? ""));

if ($role !== "doctor") {
    header("Location: ../login.php");
    exit;
}

$doctorName = $_SESSION["name"] ?? "";

// Get Doctor's Patients
$stmt = $conn->prepare("
    SELECT DISTINCT
        p.patient_id,
        p.name,
        p.gender,
        p.age,
        p.phone,
        p.address
    FROM patients p
    INNER JOIN appointments a
        ON a.patient_id = p.patient_id
    INNER JOIN doctors d
        ON d.doctor_id = a.doctor_id
    WHERE d.name = ?
    ORDER BY p.name
");

$stmt->execute([$doctorName]);
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Doctor - My Patients</title>

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
        }

        .header {
            background: #176b87;
            color: white;
            padding: 18px 25px;
        }

        .sidebar {
            width: 220px;
            background: #123b50;
            position: fixed;
            top: 65px;
            bottom: 0;
            padding-top: 20px;
        }

        .sidebar a {
            display: block;
            color: white;
            padding: 14px 20px;
            text-decoration: none;
        }

        .sidebar a:hover {
            background: #176b87;
        }

        .main {
            margin-left: 240px;
            padding: 25px;
        }

        .table-box {
            background: white;
            padding: 20px;
            border-radius: 8px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #176b87;
            color: white;
        }

        .empty {
            padding: 15px;
            color: #666;
        }
    </style>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="header">
    <h2>Doctor Panel - My Patients</h2>
</div>

<div class="sidebar">
    <a href="dashboard.php">Dashboard</a>
    <a href="appointments.php">My Appointments</a>
    <a href="patients.php">My Patients</a>
    <a href="medical_records.php">Medical Records</a>
    <a href="treatments.php">Treatments</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="main">

    <div class="table-box">
        <h2>My Patients</h2>

        <table>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Gender</th>
                <th>Age</th>
                <th>Phone</th>
                <th>Address</th>
            </tr>

            <?php if (count($patients) > 0): ?>

                <?php foreach ($patients as $patient): ?>
                    <tr>
                        <td><?= htmlspecialchars($patient["patient_id"]) ?></td>
                        <td><?= htmlspecialchars($patient["name"]) ?></td>
                        <td><?= htmlspecialchars($patient["gender"] ?? "") ?></td>
                        <td><?= htmlspecialchars($patient["age"] ?? "") ?></td>
                        <td><?= htmlspecialchars($patient["phone"] ?? "") ?></td>
                        <td><?= htmlspecialchars($patient["address"] ?? "") ?></td>
                    </tr>
                <?php endforeach; ?>

            <?php else: ?>
                <tr>
                    <td colspan="6" class="empty">
                        No patients found.
                    </td>
                </tr>
            <?php endif; ?>

        </table>
    </div>

</div>

</body>
</html>
