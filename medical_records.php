<?php
session_start();

// Check Login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Check Admin or Doctor Role
$role = strtolower(trim($_SESSION["role"] ?? ""));

if (!in_array($role, ["doctor", "admin", "administrator"], true)) {
    header("Location: login.php");
    exit;
}

// Database Connection
require_once __DIR__ . "/config/database.php";

$message = "";

// Add Medical Record
if (isset($_POST["add_record"])) {

    $stmt = $conn->prepare(
        "INSERT INTO medical_records
        (patient_id, doctor_id, diagnosis, treatment, notes)
        VALUES (?, ?, ?, ?, ?)"
    );

    $stmt->execute([
        $_POST["patient_id"],
        $_POST["doctor_id"],
        trim($_POST["diagnosis"]),
        trim($_POST["treatment"]),
        trim($_POST["notes"])
    ]);

    header("Location: medical_records.php?added=1");
    exit;
}

// Update Medical Record
if (isset($_POST["update_record"])) {

    $stmt = $conn->prepare(
        "UPDATE medical_records SET
        patient_id = ?,
        doctor_id = ?,
        diagnosis = ?,
        treatment = ?,
        notes = ?
        WHERE record_id = ?"
    );

    $stmt->execute([
        $_POST["patient_id"],
        $_POST["doctor_id"],
        trim($_POST["diagnosis"]),
        trim($_POST["treatment"]),
        trim($_POST["notes"]),
        (int)$_POST["record_id"]
    ]);

    header("Location: medical_records.php?updated=1");
    exit;
}

// Delete Medical Record
if (isset($_POST["delete_record"])) {

    try {

        $stmt = $conn->prepare(
            "DELETE FROM medical_records WHERE record_id = ?"
        );

        $stmt->execute([(int)$_POST["record_id"]]);

        header("Location: medical_records.php?deleted=1");
        exit;

    } catch (PDOException $e) {

        $message = "Record could not be deleted.";

    }
}

// Success Messages
if (isset($_GET["added"])) {
    $message = "Medical record added successfully!";
}

if (isset($_GET["updated"])) {
    $message = "Medical record updated successfully!";
}

if (isset($_GET["deleted"])) {
    $message = "Medical record deleted successfully!";
}

// Get Patients
$patients = $conn->query(
    "SELECT patient_id, name FROM patients ORDER BY name"
)->fetchAll(PDO::FETCH_ASSOC);

// Get Doctors
$doctors = $conn->query(
    "SELECT doctor_id, name FROM doctors ORDER BY name"
)->fetchAll(PDO::FETCH_ASSOC);

// Edit Record
$editRecord = null;

if (isset($_GET["edit"])) {

    $stmt = $conn->prepare(
        "SELECT * FROM medical_records WHERE record_id = ?"
    );

    $stmt->execute([(int)$_GET["edit"]]);

    $editRecord = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Search Records
$search = trim($_GET["search"] ?? "");

if ($search !== "") {

    $stmt = $conn->prepare(
        "SELECT mr.*, p.name AS patient_name,
        d.name AS doctor_name
        FROM medical_records mr
        LEFT JOIN patients p ON mr.patient_id = p.patient_id
        LEFT JOIN doctors d ON mr.doctor_id = d.doctor_id
        WHERE p.name LIKE ?
        OR d.name LIKE ?
        OR mr.diagnosis LIKE ?
        ORDER BY mr.record_id DESC"
    );

    $like = "%$search%";
    $stmt->execute([$like, $like, $like]);

} else {

    $stmt = $conn->query(
        "SELECT mr.*, p.name AS patient_name,
        d.name AS doctor_name
        FROM medical_records mr
        LEFT JOIN patients p ON mr.patient_id = p.patient_id
        LEFT JOIN doctors d ON mr.doctor_id = d.doctor_id
        ORDER BY mr.record_id DESC"
    );
}

$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total Records
$totalRecords = $conn->query(
    "SELECT COUNT(*) FROM medical_records"
)->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Medical Records | Hospital System</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #263445;
}

.sidebar {
    width: 240px;
    height: 100vh;
    background: #123b55;
    color: white;
    position: fixed;
    padding: 25px 18px;
    overflow-y: auto;
}

.logo {
    font-size: 22px;
    font-weight: bold;
    margin-bottom: 35px;
}

.sidebar a {
    display: block;
    color: #dce8ef;
    text-decoration: none;
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 8px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #24658a;
    color: white;
}

.main {
    margin-left: 240px;
    padding: 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 30px;
}

.topbar h1 {
    font-size: 27px;
    color: #123b55;
}

.topbar p {
    color: #718096;
    margin-top: 7px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    margin-bottom: 25px;
    max-width: 300px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

.stat-card h3 {
    color: #718096;
    font-size: 14px;
}

.stat-card h2 {
    color: #123b55;
    font-size: 30px;
    margin-top: 12px;
}

.section-title {
    color: #123b55;
    margin-bottom: 20px;
    font-size: 20px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.form-group label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
    font-size: 14px;
}

input, textarea, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #d7e0e8;
    border-radius: 7px;
    outline: none;
    font-size: 14px;
    font-family: Arial, sans-serif;
}

input:focus, textarea:focus, select:focus {
    border-color: #24658a;
}

textarea {
    resize: vertical;
    min-height: 90px;
}

.full {
    grid-column: 1 / -1;
}

.btn {
    padding: 11px 18px;
    border: none;
    border-radius: 7px;
    color: white;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    font-size: 14px;
}

.btn-primary {
    background: #176b9b;
}

.btn-gray {
    background: #718096;
}

.btn-edit {
    background: #e6a23c;
    padding: 7px 11px;
}

.btn-delete {
    background: #dc4c4c;
    padding: 7px 11px;
}

.message {
    background: #e0f5e9;
    color: #167344;
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 20px;
}

.search-box {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    max-width: 550px;
}

.search-box input {
    flex: 1;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 950px;
}

th {
    background: #123b55;
    color: white;
    padding: 14px;
    text-align: left;
    font-size: 14px;
}

td {
    padding: 13px;
    border-bottom: 1px solid #e6edf2;
    font-size: 14px;
    vertical-align: top;
}

tr:hover td {
    background: #f7fafc;
}

.actions {
    display: flex;
    gap: 7px;
    align-items: center;
}

.actions form {
    margin: 0;
}

.back-link {
    color: #176b9b;
    text-decoration: none;
    font-weight: bold;
}

@media (max-width: 850px) {

    .sidebar {
        width: 190px;
    }

    .main {
        margin-left: 190px;
        padding: 20px;
    }
}

@media (max-width: 600px) {

    .sidebar {
        position: static;
        width: 100%;
        height: auto;
    }

    .main {
        margin-left: 0;
        padding: 15px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }
}

</style>

<link rel="stylesheet" href="css/style.css">

</head>

<body>

<div class="sidebar">

    <div class="logo">Hospital System</div>

    <a href="index.php">Dashboard</a>
    <a href="patients.php">Patients</a>
    <a href="doctors.php">Doctors</a>
    <a href="appointments.php">Appointments</a>
    <a href="departments.php">Departments</a>
    <a href="medical_records.php" class="active">Medical Records</a>
    <a href="treatments.php">Treatments</a>
    <a href="billing.php">Billing</a>
    <a href="bills.php">Bills</a>
    <a href="payments.php">Payments</a>
    <a href="users.php">Users</a>
    <a href="roles.php">Roles</a>
    <a href="reports.php">Reports</a>
    <a href="logout.php">Logout</a>

</div>

<div class="main">

    <div class="topbar">

        <div>
            <h1>Medical Records</h1>
            <p>Manage patient medical records</p>
        </div>

        <a href="index.php" class="back-link">
            ← Back to Dashboard
        </a>

    </div>

    <?php if ($message): ?>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>

    <div class="stat-card">

        <h3>Total Medical Records</h3>

        <h2><?php echo (int)$totalRecords; ?></h2>

    </div>

    <div class="card">

        <h2 class="section-title">
            <?php echo $editRecord ? "Edit Medical Record" : "Add New Medical Record"; ?>
        </h2>

        <form method="POST">

            <?php if ($editRecord): ?>

                <input type="hidden" name="record_id"
                       value="<?php echo (int)$editRecord["record_id"]; ?>">

            <?php endif; ?>

            <div class="form-grid">

                <div class="form-group">

                    <label>Select Patient</label>

                    <select name="patient_id" required>

                        <option value="">Select Patient</option>

                        <?php foreach ($patients as $patient): ?>

                            <option value="<?php echo (int)$patient["patient_id"]; ?>"
                                <?php echo (($editRecord["patient_id"] ?? "") == $patient["patient_id"]) ? "selected" : ""; ?>>

                                <?php echo htmlspecialchars($patient["name"]); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group">

                    <label>Select Doctor</label>

                    <select name="doctor_id" required>

                        <option value="">Select Doctor</option>

                        <?php foreach ($doctors as $doctor): ?>

                            <option value="<?php echo (int)$doctor["doctor_id"]; ?>"
                                <?php echo (($editRecord["doctor_id"] ?? "") == $doctor["doctor_id"]) ? "selected" : ""; ?>>

                                <?php echo htmlspecialchars($doctor["name"]); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group full">

                    <label>Diagnosis</label>

                    <textarea name="diagnosis"
                              placeholder="Enter diagnosis"
                              required><?php echo htmlspecialchars($editRecord["diagnosis"] ?? ""); ?></textarea>

                </div>

                <div class="form-group full">

                    <label>Treatment</label>

                    <textarea name="treatment"
                              placeholder="Enter treatment"><?php echo htmlspecialchars($editRecord["treatment"] ?? ""); ?></textarea>

                </div>

                <div class="form-group full">

                    <label>Additional Notes</label>

                    <textarea name="notes"
                              placeholder="Enter additional notes"><?php echo htmlspecialchars($editRecord["notes"] ?? ""); ?></textarea>

                </div>

                <div class="form-group full">

                    <?php if ($editRecord): ?>

                        <button type="submit" name="update_record"
                                class="btn btn-primary">
                            Update Record
                        </button>

                        <a href="medical_records.php" class="btn btn-gray">
                            Cancel
                        </a>

                    <?php else: ?>

                        <button type="submit" name="add_record"
                                class="btn btn-primary">
                            + Add Medical Record
                        </button>

                    <?php endif; ?>

                </div>

            </div>

        </form>

    </div>

    <div class="card">

        <h2 class="section-title">All Medical Records</h2>

        <form method="GET" class="search-box">

            <input type="text" name="search"
                   placeholder="Search patient, doctor or diagnosis..."
                   value="<?php echo htmlspecialchars($search); ?>">

            <button type="submit" class="btn btn-primary">
                Search
            </button>

            <a href="medical_records.php" class="btn btn-gray">
                Reset
            </a>

        </form>

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>Record ID</th>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Diagnosis</th>
                        <th>Treatment</th>
                        <th>Notes</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (count($records) > 0): ?>

                    <?php foreach ($records as $record): ?>

                        <tr>

                            <td>
                                <?php echo (int)$record["record_id"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($record["patient_name"] ?? "Not Assigned"); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($record["doctor_name"] ?? "Not Assigned"); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($record["diagnosis"] ?? ""); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($record["treatment"] ?? ""); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($record["notes"] ?? ""); ?>
                            </td>

                            <td>

                                <div class="actions">

                                    <a class="btn btn-edit"
                                       href="medical_records.php?edit=<?php echo (int)$record["record_id"]; ?>">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          onsubmit="return confirm('Are you sure you want to delete this record?');">

                                        <input type="hidden" name="record_id"
                                               value="<?php echo (int)$record["record_id"]; ?>">

                                        <button type="submit"
                                                name="delete_record"
                                                class="btn btn-delete">
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" style="text-align:center;">
                            No Medical Records Found
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>
