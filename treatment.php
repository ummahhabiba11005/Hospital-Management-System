<?php
session_start();

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Check Doctor role
$role = strtolower(trim($_SESSION["role"] ?? ""));

if ($role !== "doctor") {
    header("Location: login.php");
    exit;
}

// Database connection
require_once __DIR__ . "/config/database.php";

$message = "";


$message = "";

// Add Treatment
if (isset($_POST["add_treatment"])) {

    $appointmentId = $_POST["appointment_id"] !== ""
        ? (int)$_POST["appointment_id"] : null;

    $stmt = $conn->prepare(
        "INSERT INTO treatments
        (appointment_id, description, treatment_cost)
        VALUES (?, ?, ?)"
    );

    $stmt->execute([
        $appointmentId,
        trim($_POST["description"]),
        $_POST["treatment_cost"]
    ]);

    header("Location: treatments.php?added=1");
    exit;
}

// Update Treatment
if (isset($_POST["update_treatment"])) {

    $appointmentId = $_POST["appointment_id"] !== ""
        ? (int)$_POST["appointment_id"] : null;

    $stmt = $conn->prepare(
        "UPDATE treatments SET
        appointment_id = ?,
        description = ?,
        treatment_cost = ?
        WHERE treatment_id = ?"
    );

    $stmt->execute([
        $appointmentId,
        trim($_POST["description"]),
        $_POST["treatment_cost"],
        (int)$_POST["treatment_id"]
    ]);

    header("Location: treatments.php?updated=1");
    exit;
}

// Delete Treatment
if (isset($_POST["delete_treatment"])) {

    try {

        $stmt = $conn->prepare(
            "DELETE FROM treatments WHERE treatment_id = ?"
        );

        $stmt->execute([(int)$_POST["treatment_id"]]);

        header("Location: treatments.php?deleted=1");
        exit;

    } catch (PDOException $e) {
        $message = "Treatment could not be deleted.";
    }
}

// Messages
if (isset($_GET["added"])) {
    $message = "Treatment added successfully!";
}

if (isset($_GET["updated"])) {
    $message = "Treatment updated successfully!";
}

if (isset($_GET["deleted"])) {
    $message = "Treatment deleted successfully!";
}

// Get Appointments
$appointments = $conn->query(
    "SELECT a.appointment_id, a.appointment_date,
            p.name AS patient_name,
            d.name AS doctor_name
     FROM appointments a
     LEFT JOIN patients p ON a.patient_id = p.patient_id
     LEFT JOIN doctors d ON a.doctor_id = d.doctor_id
     ORDER BY a.appointment_id DESC"
)->fetchAll(PDO::FETCH_ASSOC);

// Edit Treatment
$editTreatment = null;

if (isset($_GET["edit"])) {

    $stmt = $conn->prepare(
        "SELECT * FROM treatments WHERE treatment_id = ?"
    );

    $stmt->execute([(int)$_GET["edit"]]);
    $editTreatment = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Search Treatments
$search = trim($_GET["search"] ?? "");

if ($search !== "") {

    $stmt = $conn->prepare(
        "SELECT t.*,
                a.appointment_date,
                p.name AS patient_name,
                d.name AS doctor_name
         FROM treatments t
         LEFT JOIN appointments a ON t.appointment_id = a.appointment_id
         LEFT JOIN patients p ON a.patient_id = p.patient_id
         LEFT JOIN doctors d ON a.doctor_id = d.doctor_id
         WHERE t.description LIKE ?
         OR p.name LIKE ?
         OR d.name LIKE ?
         ORDER BY t.treatment_id DESC"
    );

    $like = "%$search%";
    $stmt->execute([$like, $like, $like]);

} else {

    $stmt = $conn->query(
        "SELECT t.*,
                a.appointment_date,
                p.name AS patient_name,
                d.name AS doctor_name
         FROM treatments t
         LEFT JOIN appointments a ON t.appointment_id = a.appointment_id
         LEFT JOIN patients p ON a.patient_id = p.patient_id
         LEFT JOIN doctors d ON a.doctor_id = d.doctor_id
         ORDER BY t.treatment_id DESC"
    );
}

$treatments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total Treatments
$totalTreatments = $conn->query(
    "SELECT COUNT(*) FROM treatments"
)->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Treatments Management | Hospital System</title>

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
    min-width: 850px;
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
    <a href="medical_records.php">Medical Records</a>
    <a href="treatments.php" class="active">Treatments</a>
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
            <h1>Treatments Management</h1>
            <p>Manage patient treatments and costs</p>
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

        <h3>Total Treatments</h3>

        <h2><?php echo (int)$totalTreatments; ?></h2>

    </div>

    <div class="card">

        <h2 class="section-title">
            <?php echo $editTreatment ? "Edit Treatment" : "Add New Treatment"; ?>
        </h2>

        <form method="POST">

            <?php if ($editTreatment): ?>

                <input type="hidden" name="treatment_id"
                       value="<?php echo (int)$editTreatment["treatment_id"]; ?>">

            <?php endif; ?>

            <div class="form-grid">

                <div class="form-group full">

                    <label>Select Appointment</label>

                    <select name="appointment_id">

                        <option value="">No Appointment Selected</option>

                        <?php foreach ($appointments as $appointment): ?>

                            <option value="<?php echo (int)$appointment["appointment_id"]; ?>"
                                <?php echo (($editTreatment["appointment_id"] ?? "") == $appointment["appointment_id"]) ? "selected" : ""; ?>>

                                <?php echo "Appointment #" . (int)$appointment["appointment_id"]; ?>

                                <?php echo " - " . htmlspecialchars($appointment["patient_name"] ?? "Unknown Patient"); ?>

                                <?php echo " - " . htmlspecialchars($appointment["doctor_name"] ?? "Unknown Doctor"); ?>

                                <?php echo " - " . htmlspecialchars($appointment["appointment_date"] ?? ""); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group full">

                    <label>Treatment Description</label>

                    <textarea name="description"
                              maxlength="100"
                              placeholder="Enter treatment description"
                              required><?php echo htmlspecialchars($editTreatment["description"] ?? ""); ?></textarea>

                </div>

                <div class="form-group full">

                    <label>Treatment Cost</label>

                    <input type="number"
                           name="treatment_cost"
                           step="0.01"
                           min="0"
                           placeholder="Enter treatment cost"
                           value="<?php echo htmlspecialchars($editTreatment["treatment_cost"] ?? ""); ?>"
                           required>

                </div>

                <div class="form-group full">

                    <?php if ($editTreatment): ?>

                        <button type="submit" name="update_treatment"
                                class="btn btn-primary">
                            Update Treatment
                        </button>

                        <a href="treatments.php" class="btn btn-gray">
                            Cancel
                        </a>

                    <?php else: ?>

                        <button type="submit" name="add_treatment"
                                class="btn btn-primary">
                            + Add Treatment
                        </button>

                    <?php endif; ?>

                </div>

            </div>

        </form>

    </div>

    <div class="card">

        <h2 class="section-title">All Treatments</h2>

        <form method="GET" class="search-box">

            <input type="text" name="search"
                   placeholder="Search treatment, patient or doctor..."
                   value="<?php echo htmlspecialchars($search); ?>">

            <button type="submit" class="btn btn-primary">
                Search
            </button>

            <a href="treatments.php" class="btn btn-gray">
                Reset
            </a>

        </form>

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>Treatment ID</th>
                        <th>Appointment</th>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Description</th>
                        <th>Cost</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (count($treatments) > 0): ?>

                    <?php foreach ($treatments as $treatment): ?>

                        <tr>

                            <td>
                                <?php echo (int)$treatment["treatment_id"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($treatment["appointment_id"] ?? ""); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($treatment["patient_name"] ?? "Not Assigned"); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($treatment["doctor_name"] ?? "Not Assigned"); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($treatment["description"] ?? ""); ?>
                            </td>

                            <td>
                                Rs. <?php echo htmlspecialchars($treatment["treatment_cost"] ?? "0"); ?>
                            </td>

                            <td>

                                <div class="actions">

                                    <a class="btn btn-edit"
                                       href="treatments.php?edit=<?php echo (int)$treatment["treatment_id"]; ?>">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          onsubmit="return confirm('Are you sure you want to delete this treatment?');">

                                        <input type="hidden" name="treatment_id"
                                               value="<?php echo (int)$treatment["treatment_id"]; ?>">

                                        <button type="submit"
                                                name="delete_treatment"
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
                            No Treatments Found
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
