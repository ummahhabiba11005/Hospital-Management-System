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

// Add Treatment
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_treatment"])) {

    $appointmentId = (int)($_POST["appointment_id"] ?? 0);
    $description = trim($_POST["description"] ?? "");
    $treatmentCost = $_POST["treatment_cost"] ?? "";

    if ($doctorId <= 0) {
        $message = "Doctor profile not found.";
    } elseif (
        $appointmentId <= 0 ||
        $description === "" ||
        $treatmentCost === "" ||
        !is_numeric($treatmentCost) ||
        (float)$treatmentCost < 0
    ) {
        $message = "Please enter valid treatment details.";
    } else {
        try {
            // Check appointment belongs to this doctor
            $check = $conn->prepare(
                "SELECT appointment_id
                 FROM appointments
                 WHERE appointment_id = ? AND doctor_id = ?"
            );

            $check->execute([$appointmentId, $doctorId]);

            if (!$check->fetch()) {
                $message = "Please select your own appointment.";
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO treatments
                     (appointment_id, description, treatment_cost)
                     VALUES (?, ?, ?)"
                );

                $stmt->execute([
                    $appointmentId,
                    $description,
                    (float)$treatmentCost
                ]);

                logActivity(
                    $conn,
                    $currentUserId,
                    "Doctor added treatment for appointment ID: " . $appointmentId
                );

                $message = "Treatment added successfully.";
            }

        } catch (PDOException $e) {
            $message = "Unable to save treatment.";
        }
    }
}

// Get Doctor's Appointments
$appointments = [];

if ($doctorId > 0) {
    $stmt = $conn->prepare(
        "SELECT a.appointment_id, a.appointment_date,
                p.name AS patient_name
         FROM appointments a
         LEFT JOIN patients p
         ON a.patient_id = p.patient_id
         WHERE a.doctor_id = ?
         ORDER BY a.appointment_date DESC"
    );

    $stmt->execute([$doctorId]);
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get Doctor's Treatments
$treatments = [];

if ($doctorId > 0) {
    $stmt = $conn->prepare(
        "SELECT t.treatment_id, t.description,
                t.treatment_cost, a.appointment_id,
                p.name AS patient_name
         FROM treatments t
         INNER JOIN appointments a
         ON t.appointment_id = a.appointment_id
         LEFT JOIN patients p
         ON a.patient_id = p.patient_id
         WHERE a.doctor_id = ?
         ORDER BY t.treatment_id DESC"
    );

    $stmt->execute([$doctorId]);
    $treatments = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Treatment Management</title>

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
    <a href="medical_records.php">Medical Records</a>
    <a href="treatments.php" class="active">Treatments</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="main">

    <h2>Treatment Management</h2>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="box">

        <h3>Add New Treatment</h3>

        <form method="POST">

            <label>Select Appointment</label>

            <select name="appointment_id" required>
                <option value="">Select Appointment</option>

                <?php foreach ($appointments as $appointment): ?>
                    <option value="<?php echo (int)$appointment["appointment_id"]; ?>">
                        <?php
                        echo "Appointment #" . (int)$appointment["appointment_id"]
                            . " - " . htmlspecialchars($appointment["patient_name"] ?? "N/A")
                            . " - " . htmlspecialchars($appointment["appointment_date"] ?? "");
                        ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <label>Treatment Description</label>
            <textarea name="description" rows="3" required></textarea>

            <label>Treatment Cost</label>
            <input type="number" name="treatment_cost"
                   min="0" step="0.01" required>

            <button type="submit" name="add_treatment">
                Save Treatment
            </button>

        </form>

    </div>

    <div class="box">

        <h3>My Treatment Records</h3>

        <table>
            <tr>
                <th>Treatment ID</th>
                <th>Appointment ID</th>
                <th>Patient</th>
                <th>Description</th>
                <th>Cost</th>
            </tr>

            <?php foreach ($treatments as $treatment): ?>
                <tr>
                    <td><?php echo (int)$treatment["treatment_id"]; ?></td>
                    <td><?php echo (int)$treatment["appointment_id"]; ?></td>
                    <td><?php echo htmlspecialchars($treatment["patient_name"] ?? "N/A"); ?></td>
                    <td><?php echo htmlspecialchars($treatment["description"] ?? ""); ?></td>
                    <td>Rs. <?php echo number_format((float)$treatment["treatment_cost"], 2); ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($treatments) === 0): ?>
                <tr>
                    <td colspan="5">No treatments found.</td>
                </tr>
            <?php endif; ?>

        </table>

    </div>

</div>

</body>
</html>
