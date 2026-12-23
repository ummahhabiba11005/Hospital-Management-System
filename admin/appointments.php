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

// Search appointments
$search = trim($_GET["search"] ?? "");

$sql = "
    SELECT
        a.appointment_id,
        p.name AS patient_name,
        d.name AS doctor_name,
        a.appointment_date
    FROM appointments a
    LEFT JOIN patients p ON a.patient_id = p.patient_id
    LEFT JOIN doctors d ON a.doctor_id = d.doctor_id
";

if ($search !== "") {
    $sql .= "
        WHERE p.name LIKE :search
        OR d.name LIKE :search
        OR CAST(a.appointment_id AS CHAR) LIKE :search
    ";
}

$sql .= " ORDER BY a.appointment_date DESC";

$stmt = $conn->prepare($sql);

if ($search !== "") {
    $stmt->execute(["search" => "%" . $search . "%"]);
} else {
    $stmt->execute();
}

$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total appointments
$totalAppointments = $conn->query(
    "SELECT COUNT(*) FROM appointments"
)->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin - Appointments</title>

    <style>

        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            background: #f1f5f9;
        }

        .sidebar {
            width: 230px;
            height: 100vh;
            background: #123b55;
            color: white;
            position: fixed;
            padding: 25px 15px;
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
            margin: 7px 0;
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

        .card {
            background: white;
            padding: 22px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px #00000010;
            overflow-x: auto;
        }

        h1, h3 {
            color: #123b55;
        }

        .count {
            font-size: 30px;
            color: #1769aa;
            font-weight: bold;
        }

        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        input {
            padding: 11px;
            width: 100%;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button, .reset-btn {
            padding: 10px 16px;
            background: #1769aa;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .reset-btn {
            background: #64748b;
        }

        table {
            width: 100%;
            min-width: 600px;
            border-collapse: collapse;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #1769aa;
            color: white;
        }

        .empty {
            text-align: center;
            padding: 20px;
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
    <a href="users.php">Users Management</a>
    <a href="doctors.php">Doctors</a>
    <a href="departments.php">Departments</a>
    <a href="patients.php">Patients</a>
    <a href="appointments.php" class="active">Appointments</a>
    <a href="../roles.php">Roles</a>
    <a href="reports.php">Reports</a>
    <a href="../activity_logs.php">Activity Logs</a>
    <a href="../settings.php">Settings</a>
    <a href="../logout.php">Logout</a>

</div>

<div class="main">

    <h1>Appointments Management</h1>

    <div class="card">

        <h3>Total Appointments</h3>

        <div class="count">
            <?php echo (int)$totalAppointments; ?>
        </div>

    </div>

    <div class="card">

        <h3>Appointments List</h3>

        <form method="GET" class="search-form">

            <input
                type="text"
                name="search"
                placeholder="Search patient, doctor or ID"
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <button type="submit">Search</button>

            <a href="appointments.php" class="reset-btn">Reset</a>

        </form>

        <table>

            <tr>
                <th>ID</th>
                <th>Patient</th>
                <th>Doctor</th>
                <th>Appointment Date</th>
            </tr>

            <?php if (count($appointments) > 0): ?>

                <?php foreach ($appointments as $appointment): ?>

                    <tr>

                        <td>
                            <?php echo (int)$appointment["appointment_id"]; ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($appointment["patient_name"] ?? "Not Available"); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($appointment["doctor_name"] ?? "Not Available"); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($appointment["appointment_date"] ?? "Not Available"); ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="4" class="empty">
                        No appointments found.
                    </td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

</div>

</body>
</html>
