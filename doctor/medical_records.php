<?php
session_start();

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../actions/activity_log.php";

// Login check
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

// Doctor role check
$role = strtolower(trim($_SESSION["role"] ?? ""));

if ($role !== "doctor") {
    header("Location: ../login.php");
    exit;
}

$message = "";
$doctorName = $_SESSION["name"] ?? "";
$currentUserId = (int)$_SESSION["user_id"];

// Get Doctor ID
$stmt = $conn->prepare(
    "SELECT doctor_id FROM doctors WHERE name = ? LIMIT 1"
);
$stmt->execute([$doctorName]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);

$doctorId = $doctor ? (int)$doctor["doctor_id"] : 0;

// Add Medical Record
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_record"])) {

    $patientId = (int)($_POST["patient_id"] ?? 0);
    $diagnosis = trim($_POST["diagnosis"] ?? "");
    $treatment = trim($_POST["treatment"] ?? "");
    $notes = trim($_POST["notes"] ?? "");

    if ($doctorId <= 0) {
        $message = "Doctor profile not found. Please contact administrator.";
    } elseif ($patientId <= 0 || $diagnosis === "") {
        $message = "Please select a patient and enter diagnosis.";
    } else {
        try {
            // Verify patient is assigned to this doctor
            $check = $conn->prepare(
                "SELECT COUNT(*) FROM appointments
                 WHERE patient_id = ? AND doctor_id = ?"
            );
            $check->execute([$patientId, $doctorId]);

            if ((int)$check->fetchColumn() > 0) {

                $stmt = $conn->prepare(
                    "INSERT INTO medical_records
                     (patient_id, doctor_id, diagnosis, treatment, notes)
                     VALUES (?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $patientId,
                    $doctorId,
                    $diagnosis,
                    $treatment,
                    $notes
                ]);

                logActivity(
                    $conn,
                    $currentUserId,
                    "Doctor added medical record for patient ID: " . $patientId
                );

                $message = "Medical record added successfully.";

            } else {
                $message = "This patient is not assigned to you.";
            }

        } catch (PDOException $e) {
            $message = "Unable to save medical record.";
        }
    }
}

// Get Doctor's Patients
$patients = [];

if ($doctorId > 0) {
    $stmt = $conn->prepare(
        "SELECT DISTINCT p.patient_id, p.name
         FROM patients p
         INNER JOIN appointments a
         ON p.patient_id = a.patient_id
         WHERE a.doctor_id = ?
         ORDER BY p.name"
    );

    $stmt->execute([$doctorId]);
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get Doctor's Medical Records
$records = [];

if ($doctorId > 0) {
    $stmt = $conn->prepare(
        "SELECT mr.record_id, mr.diagnosis, mr.treatment,
                mr.notes, p.name AS patient_name
         FROM medical_records mr
         LEFT JOIN patients p
         ON mr.patient_id = p.patient_id
         WHERE mr.doctor_id = ?
         ORDER BY mr.record_id DESC"
    );

    $stmt->execute([$doctorId]);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Medical Records</title>

    <link rel="stylesheet" href="../css/style.css">

    <style>
        .box {
            background: white;
            padding: 22px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px #00000010;
            overflow-x: auto;
        }

        .box h3 {
            color: #123b65;
            margin-top: 0;
        }

        .message {
            background: #dbeafe;
            color: #123b65;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #123b65;
            color: white;
        }
    </style>
</head>

<body>

<div class="sidebar">
    <h2>Doctor Panel</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="appointments.php">My Appointments</a>
    <a href="patients.php">My Patients</a>
    <a href="medical_records.php" class="active">Medical Records</a>
    <a href="treatments.php">Treatments</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="main">

    <div class="topbar">
        <h1>Medical Records Management</h1>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="box">

        <h3>Add Medical Record</h3>

        <form method="POST">

            <label>Select Patient</label>

            <select name="patient_id" required>
                <option value="">Select Patient</option>

                <?php foreach ($patients as $patient): ?>
                    <option value="<?php echo (int)$patient["patient_id"]; ?>">
                        <?php echo htmlspecialchars($patient["name"]); ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <label>Diagnosis</label>
            <textarea name="diagnosis" rows="3" required></textarea>

            <label>Treatment</label>
            <textarea name="treatment" rows="3"></textarea>

            <label>Additional Notes</label>
            <textarea name="notes" rows="3"></textarea>

            <button type="submit" name="add_record">
                Save Medical Record
            </button>

        </form>

    </div>

    <div class="box">

        <h3>My Medical Records</h3>

        <table>
            <tr>
                <th>Record ID</th>
                <th>Patient</th>
                <th>Diagnosis</th>
                <th>Treatment</th>
                <th>Notes</th>
            </tr>

            <?php foreach ($records as $record): ?>
                <tr>
                    <td><?php echo (int)$record["record_id"]; ?></td>
                    <td><?php echo htmlspecialchars($record["patient_name"] ?? "N/A"); ?></td>
                    <td><?php echo htmlspecialchars($record["diagnosis"] ?? ""); ?></td>
                    <td><?php echo htmlspecialchars($record["treatment"] ?? ""); ?></td>
                    <td><?php echo htmlspecialchars($record["notes"] ?? ""); ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($records) === 0): ?>
                <tr>
                    <td colspan="5">No medical records found.</td>
                </tr>
            <?php endif; ?>

        </table>

    </div>

</div>

</body>
</html>
