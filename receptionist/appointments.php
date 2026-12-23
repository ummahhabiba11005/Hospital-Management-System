<?php
session_start();

require_once __DIR__ . "/../config/database.php";

// Login check
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

// Receptionist role check
$role = strtolower(trim($_SESSION["role"] ?? ""));

if ($role !== "receptionist") {
    header("Location: ../login.php");
    exit;
}

$message = "";

// Book Appointment
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["book_appointment"])) {

    $patient_id = (int)($_POST["patient_id"] ?? 0);
    $doctor_id = (int)($_POST["doctor_id"] ?? 0);
    $appointment_date = trim($_POST["appointment_date"] ?? "");

    if ($patient_id <= 0 || $doctor_id <= 0 || $appointment_date === "") {
        $message = "Please fill all appointment details.";
    } else {
        $stmt = $conn->prepare(
            "SELECT COUNT(*) FROM patients WHERE patient_id = ?"
        );
        $stmt->execute([$patient_id]);
        $patientExists = $stmt->fetchColumn();

        $stmt = $conn->prepare(
            "SELECT COUNT(*) FROM doctors WHERE doctor_id = ?"
        );
        $stmt->execute([$doctor_id]);
        $doctorExists = $stmt->fetchColumn();

        if (!$patientExists || !$doctorExists) {
            $message = "Invalid patient or doctor selected.";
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
    }
}

// Cancel Appointment
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["cancel_appointment"])) {

    $appointment_id = (int)($_POST["appointment_id"] ?? 0);

    if ($appointment_id > 0) {
        $stmt = $conn->prepare(
            "DELETE FROM appointments WHERE appointment_id = ?"
        );

        $stmt->execute([$appointment_id]);

        $message = $stmt->rowCount() > 0
            ? "Appointment cancelled successfully."
            : "Appointment not found.";
    }
}

// Get Patients
$stmt = $conn->query(
    "SELECT patient_id, name FROM patients ORDER BY name"
);
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get Doctors
$stmt = $conn->query(
    "SELECT doctor_id, name FROM doctors ORDER BY name"
);
$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get Appointments
$stmt = $conn->query("
    SELECT
        a.appointment_id,
        p.name AS patient_name,
        d.name AS doctor_name,
        a.appointment_date
    FROM appointments a
    LEFT JOIN patients p ON a.patient_id = p.patient_id
    LEFT JOIN doctors d ON a.doctor_id = d.doctor_id
    ORDER BY a.appointment_date DESC
");

$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receptionist - Appointments</title>

    <link rel="stylesheet" href="../css/style.css">

    <style>
        .appointment-form {
            background: white;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .appointment-form label {
            display: block;
            margin: 12px 0 6px;
            font-weight: bold;
        }

        .appointment-form input,
        .appointment-form select {
            width: 100%;
            padding: 12px;
            border: 1px solid #d7e0e8;
            border-radius: 7px;
        }

        .cancel-btn {
            background: #c0392b;
            padding: 8px 12px;
        }

        .cancel-btn:hover {
            background: #922b21;
        }

        .message {
            padding: 13px;
            background: #e0f5e9;
            color: #167344;
            border-radius: 7px;
            margin-bottom: 20px;
        }
    </style>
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

    <?php if ($message !== ""): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="appointment-form">

        <h2 class="section-title">Book New Appointment</h2>

        <form method="POST">

            <label>Select Patient</label>
            <select name="patient_id" required>
                <option value="">Choose Patient</option>

                <?php foreach ($patients as $patient): ?>
                    <option value="<?php echo (int)$patient["patient_id"]; ?>">
                        <?php echo htmlspecialchars($patient["name"]); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Select Doctor</label>
            <select name="doctor_id" required>
                <option value="">Choose Doctor</option>

                <?php foreach ($doctors as $doctor): ?>
                    <option value="<?php echo (int)$doctor["doctor_id"]; ?>">
                        <?php echo htmlspecialchars($doctor["name"]); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Appointment Date</label>
            <input type="date" name="appointment_date" required>

            <button type="submit" name="book_appointment">
                Book Appointment
            </button>

        </form>

    </div>

    <div class="card">

        <h2 class="section-title">All Appointments</h2>

        <table>
            <tr>
                <th>ID</th>
                <th>Patient</th>
                <th>Doctor</th>
                <th>Date</th>
                <th>Action</th>
            </tr>

            <?php if (count($appointments) > 0): ?>

                <?php foreach ($appointments as $appointment): ?>
                    <tr>
                        <td><?php echo (int)$appointment["appointment_id"]; ?></td>

                        <td>
                            <?php echo htmlspecialchars($appointment["patient_name"] ?? "N/A"); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($appointment["doctor_name"] ?? "N/A"); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($appointment["appointment_date"] ?? ""); ?>
                        </td>

                        <td>
                            <form method="POST"
                                  onsubmit="return confirm('Are you sure you want to cancel this appointment?');">

                                <input type="hidden"
                                       name="appointment_id"
                                       value="<?php echo (int)$appointment["appointment_id"]; ?>">

                                <button type="submit"
                                        name="cancel_appointment"
                                        class="cancel-btn">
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

        </table>

    </div>

</div>

</body>
</html>
