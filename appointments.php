<?php
session_start();

require_once __DIR__ . "/config/database.php";

// Login check
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

// Receptionist role check
$role = strtolower(trim($_SESSION["role"] ?? ""));

if ($role !== "receptionist") {
    die("Access Denied: Receptionist only.");
}

$message = "";
$error = "";

// Add appointment
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_appointment"])) {

    $patient_id = (int)($_POST["patient_id"] ?? 0);
    $doctor_id = (int)($_POST["doctor_id"] ?? 0);
    $appointment_date = trim($_POST["appointment_date"] ?? "");

    if ($patient_id <= 0 || $doctor_id <= 0 || $appointment_date === "") {
        $error = "Please fill all fields.";
    } else {
        try {
            // Check patient
            $checkPatient = $conn->prepare(
                "SELECT patient_id FROM patients WHERE patient_id = ?"
            );
            $checkPatient->execute([$patient_id]);

            // Check doctor
            $checkDoctor = $conn->prepare(
                "SELECT doctor_id FROM doctors WHERE doctor_id = ?"
            );
            $checkDoctor->execute([$doctor_id]);

            if (!$checkPatient->fetch()) {
                $error = "Selected patient does not exist.";
            } elseif (!$checkDoctor->fetch()) {
                $error = "Selected doctor does not exist.";
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO appointments
                    (patient_id, doctor_id, appointment_date)
                    VALUES (?, ?, ?)"
                );

                $stmt->execute([
                    $patient_id,
                    $doctor_id,
                    $appointment_date
                ]);

                $message = "Appointment booked successfully.";
            }

        } catch (PDOException $e) {
            $error = "Database error. Please try again.";
        }
    }
}

// Cancel appointment
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["cancel_appointment"])) {

    $appointment_id = (int)($_POST["appointment_id"] ?? 0);

    if ($appointment_id > 0) {
        try {
            $stmt = $conn->prepare(
                "DELETE FROM appointments WHERE appointment_id = ?"
            );
            $stmt->execute([$appointment_id]);

            $message = $stmt->rowCount() > 0
                ? "Appointment cancelled successfully."
                : "Appointment not found.";

        } catch (PDOException $e) {
            $error = "Unable to cancel appointment.";
        }
    }
}

// Fetch patients
$patients = $conn->query(
    "SELECT patient_id, name FROM patients ORDER BY name"
)->fetchAll(PDO::FETCH_ASSOC);

// Fetch doctors
$doctors = $conn->query(
    "SELECT doctor_id, name, specialization FROM doctors ORDER BY name"
)->fetchAll(PDO::FETCH_ASSOC);

// Fetch appointments
$appointments = $conn->query(
    "SELECT a.appointment_id, a.appointment_date,
            p.name AS patient_name,
            d.name AS doctor_name
     FROM appointments a
     LEFT JOIN patients p ON a.patient_id = p.patient_id
     LEFT JOIN doctors d ON a.doctor_id = d.doctor_id
     ORDER BY a.appointment_date DESC"
)->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Appointments</title>

    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="sidebar">
    <div class="logo">Receptionist Panel</div>

    <a href="dashboard.php">Dashboard</a>
    <a href="patients.php">Patients</a>
    <a href="appointments.php" class="active">Appointments</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="main">

    <div class="topbar">
        <div>
            <h1>Appointment Management</h1>
            <p>Book and manage patient appointments</p>
        </div>
    </div>

    <div class="card">
        <h2 class="section-title">Book New Appointment</h2>

        <?php if ($message !== ""): ?>
            <div class="message">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="message" style="background:#ffe4e4;color:#a00000;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label>Patient</label>
            <select name="patient_id" required>
                <option value="">Select Patient</option>

                <?php foreach ($patients as $patient): ?>
                    <option value="<?= (int)$patient["patient_id"] ?>">
                        <?= htmlspecialchars($patient["name"]) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Doctor</label>
            <select name="doctor_id" required>
                <option value="">Select Doctor</option>

                <?php foreach ($doctors as $doctor): ?>
                    <option value="<?= (int)$doctor["doctor_id"] ?>">
                        <?= htmlspecialchars($doctor["name"]) ?>
                        - <?= htmlspecialchars($doctor["specialization"]) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Appointment Date</label>
            <input
                type="date"
                name="appointment_date"
                min="<?= date('Y-m-d') ?>"
                required
            >

            <button type="submit" name="add_appointment">
                Book Appointment
            </button>

        </form>
    </div>

    <div class="card">
        <h2 class="section-title">All Appointments</h2>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Patient</th>
                    <th>Doctor</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($appointments) > 0): ?>

                    <?php foreach ($appointments as $appointment): ?>
                        <tr>
                            <td>
                                <?= (int)$appointment["appointment_id"] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($appointment["patient_name"] ?? "N/A") ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($appointment["doctor_name"] ?? "N/A") ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($appointment["appointment_date"]) ?>
                            </td>

                            <td>
                                <form method="POST"
                                      onsubmit="return confirm('Cancel this appointment?');">

                                    <input type="hidden"
                                           name="appointment_id"
                                           value="<?= (int)$appointment["appointment_id"] ?>">

                                    <button type="submit"
                                            name="cancel_appointment">
                                        Cancel
                                    </button>

                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="5">No appointments found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>
