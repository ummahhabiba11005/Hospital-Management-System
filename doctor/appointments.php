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

// Get Doctor ID
$doctorName = $_SESSION["name"] ?? "";

$stmt = $conn->prepare(
    "SELECT doctor_id FROM doctors WHERE name = ? LIMIT 1"
);
$stmt->execute([$doctorName]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);

$doctorId = $doctor ? (int)$doctor["doctor_id"] : 0;

// Search appointments
$search = trim($_GET["search"] ?? "");

$appointments = [];

if ($doctorId > 0) {

    $sql = "
        SELECT
            a.appointment_id,
            p.name AS patient_name,
            d.name AS doctor_name,
            a.appointment_date
        FROM appointments a
        INNER JOIN doctors d
            ON a.doctor_id = d.doctor_id
        LEFT JOIN patients p
            ON a.patient_id = p.patient_id
        WHERE a.doctor_id = :doctor_id
    ";

    if ($search !== "") {
        $sql .= "
            AND (
                p.name LIKE :search
                OR CAST(a.appointment_id AS CHAR) LIKE :search
                OR a.appointment_date LIKE :search
            )
        ";
    }

    $sql .= " ORDER BY a.appointment_date DESC";

    $stmt = $conn->prepare($sql);

    $params = ["doctor_id" => $doctorId];

    if ($search !== "") {
        $params["search"] = "%$search%";
    }

    $stmt->execute($params);

    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$totalAppointments = count($appointments);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Doctor Appointments</title>

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
        }

        .sidebar {
            width: 220px;
            height: 100vh;
            background: #172b4d;
            color: white;
            position: fixed;
            padding: 20px;
            box-sizing: border-box;
        }

        .sidebar h2 {
            font-size: 21px;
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

        .sidebar a:hover {
            background: #29466f;
        }

        .main {
            margin-left: 220px;
            padding: 30px;
        }

        .card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 6px #ddd;
            overflow-x: auto;
        }

        .number {
            color: #1769aa;
            font-size: 28px;
            font-weight: bold;
        }

        input {
            padding: 10px;
            width: 260px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button {
            padding: 10px 16px;
            background: #1769aa;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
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
    </style>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="sidebar">
    <h2>Doctor Panel</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="appointments.php">My Appointments</a>
    <a href="patients.php">My Patients</a>
    <a href="medical_records.php">Medical Records</a>
    <a href="treatments.php">Treatments</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="main">

    <h1>My Appointments</h1>

    <div class="card">
        <h3>Total My Appointments</h3>
        <div class="number">
            <?php echo $totalAppointments; ?>
        </div>
    </div>

    <div class="card">
        <h3>Appointments List</h3>

        <form method="GET">
            <input
                type="text"
                name="search"
                placeholder="Search patient, ID or date"
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <button type="submit">Search</button>
        </form>

        <br>

        <table>
            <tr>
                <th>Appointment ID</th>
                <th>Patient Name</th>
                <th>Doctor Name</th>
                <th>Appointment Date</th>
            </tr>

            <?php if (count($appointments) > 0): ?>

                <?php foreach ($appointments as $appointment): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($appointment["appointment_id"]); ?></td>
                        <td><?php echo htmlspecialchars($appointment["patient_name"] ?? "Not Available"); ?></td>
                        <td><?php echo htmlspecialchars($appointment["doctor_name"] ?? "Not Available"); ?></td>
                        <td><?php echo htmlspecialchars($appointment["appointment_date"] ?? "Not Available"); ?></td>
                    </tr>
                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="4">No appointments found.</td>
                </tr>

            <?php endif; ?>

        </table>
    </div>

</div>

</body>
</html>
