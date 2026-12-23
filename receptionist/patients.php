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
$editPatient = null;

// Add patient
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_patient"])) {

    $name = trim($_POST["name"] ?? "");
    $gender = trim($_POST["gender"] ?? "");
    $age = (int)($_POST["age"] ?? 0);
    $phone = trim($_POST["phone"] ?? "");
    $address = trim($_POST["address"] ?? "");

    if ($name === "" || $gender === "" || $age <= 0 || $phone === "") {
        $message = "Please fill all required fields.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO patients (name, gender, age, phone, address)
             VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->execute([$name, $gender, $age, $phone, $address]);

        $message = "Patient registered successfully.";
    }
}

// Update patient
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_patient"])) {

    $patient_id = (int)($_POST["patient_id"] ?? 0);
    $name = trim($_POST["name"] ?? "");
    $gender = trim($_POST["gender"] ?? "");
    $age = (int)($_POST["age"] ?? 0);
    $phone = trim($_POST["phone"] ?? "");
    $address = trim($_POST["address"] ?? "");

    if ($patient_id <= 0 || $name === "" || $gender === "" || $age <= 0 || $phone === "") {
        $message = "Please fill all required fields.";
    } else {
        $stmt = $conn->prepare(
            "UPDATE patients
             SET name = ?, gender = ?, age = ?, phone = ?, address = ?
             WHERE patient_id = ?"
        );

        $stmt->execute([
            $name, $gender, $age, $phone, $address, $patient_id
        ]);

        $message = "Patient information updated successfully.";
    }
}

// Get patient for editing
if (isset($_GET["edit"])) {

    $patient_id = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM patients WHERE patient_id = ?"
    );

    $stmt->execute([$patient_id]);
    $editPatient = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Search patients
$search = trim($_GET["search"] ?? "");

if ($search !== "") {

    $stmt = $conn->prepare(
        "SELECT * FROM patients
         WHERE name LIKE ?
         OR phone LIKE ?
         ORDER BY patient_id DESC"
    );

    $term = "%" . $search . "%";
    $stmt->execute([$term, $term]);

    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

} else {

    $patients = $conn->query(
        "SELECT * FROM patients ORDER BY patient_id DESC"
    )->fetchAll(PDO::FETCH_ASSOC);
}

$totalPatients = $conn->query(
    "SELECT COUNT(*) FROM patients"
)->fetchColumn();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Receptionist - Patient Management</title>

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
            background: #123b65;
            color: white;
            position: fixed;
            padding: 25px 15px;
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 30px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 13px;
            margin: 7px 0;
            border-radius: 5px;
        }

        .sidebar a:hover {
            background: #2563a6;
        }

        .main {
            margin-left: 230px;
            padding: 30px;
        }

        .box {
            background: white;
            padding: 22px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px #00000010;
        }

        h2, h3 {
            color: #123b65;
            margin-top: 0;
        }

        label {
            display: block;
            margin: 12px 0 6px;
            font-weight: bold;
        }

        input, select, textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button, .edit-link {
            display: inline-block;
            border: none;
            padding: 10px 16px;
            border-radius: 5px;
            cursor: pointer;
            color: white;
            background: #2563a6;
            text-decoration: none;
            margin-top: 15px;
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
            background: #eaf1f8;
        }

        .search-form {
            display: flex;
            gap: 10px;
        }

        .search-form input {
            flex: 1;
        }

        .search-form button {
            margin-top: 0;
        }
    </style>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="sidebar">
    <h2>Receptionist</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="patients.php">Patients</a>
    <a href="appointments.php">Appointments</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="main">

    <h2>Patient Management</h2>

    <div class="box">
        <h3>Total Patients: <?php echo $totalPatients; ?></h3>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="box">

        <h3>
            <?php echo $editPatient ? "Update Patient" : "Register New Patient"; ?>
        </h3>

        <form method="POST">

            <?php if ($editPatient): ?>
                <input type="hidden" name="patient_id"
                       value="<?php echo $editPatient["patient_id"]; ?>">
            <?php endif; ?>

            <label>Patient Name</label>
            <input type="text" name="name" required
                   value="<?php echo htmlspecialchars($editPatient["name"] ?? ""); ?>">

            <label>Gender</label>
            <select name="gender" required>
                <option value="">Select Gender</option>
                <option value="Male" <?php echo (($editPatient["gender"] ?? "") === "Male") ? "selected" : ""; ?>>Male</option>
                <option value="Female" <?php echo (($editPatient["gender"] ?? "") === "Female") ? "selected" : ""; ?>>Female</option>
                <option value="Other" <?php echo (($editPatient["gender"] ?? "") === "Other") ? "selected" : ""; ?>>Other</option>
            </select>

            <label>Age</label>
            <input type="number" name="age" min="1" required
                   value="<?php echo htmlspecialchars((string)($editPatient["age"] ?? "")); ?>">

            <label>Phone</label>
            <input type="text" name="phone" required
                   value="<?php echo htmlspecialchars($editPatient["phone"] ?? ""); ?>">

            <label>Address</label>
            <textarea name="address" rows="3"><?php echo htmlspecialchars($editPatient["address"] ?? ""); ?></textarea>

            <?php if ($editPatient): ?>
                <button type="submit" name="update_patient">Update Patient</button>
                <a href="patients.php" class="edit-link">Cancel Edit</a>
            <?php else: ?>
                <button type="submit" name="add_patient">Register Patient</button>
            <?php endif; ?>

        </form>

    </div>

    <div class="box">

        <h3>Patient Records</h3>

        <form method="GET" class="search-form">
            <input type="text" name="search"
                   placeholder="Search by patient name or phone"
                   value="<?php echo htmlspecialchars($search); ?>">

            <button type="submit">Search</button>
        </form>

        <br>

        <table>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Gender</th>
                <th>Age</th>
                <th>Phone</th>
                <th>Address</th>
                <th>Action</th>
            </tr>

            <?php foreach ($patients as $patient): ?>
                <tr>
                    <td><?php echo $patient["patient_id"]; ?></td>
                    <td><?php echo htmlspecialchars($patient["name"]); ?></td>
                    <td><?php echo htmlspecialchars($patient["gender"]); ?></td>
                    <td><?php echo $patient["age"]; ?></td>
                    <td><?php echo htmlspecialchars($patient["phone"]); ?></td>
                    <td><?php echo htmlspecialchars($patient["address"] ?? ""); ?></td>
                    <td>
                        <a class="edit-link"
                           href="patients.php?edit=<?php echo $patient["patient_id"]; ?>">
                            Edit
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>

        </table>

    </div>

</div>

</body>
</html>
