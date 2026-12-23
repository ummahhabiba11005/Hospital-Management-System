<?php
session_start();

// Check Login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Check Admin Role
$role = strtolower(trim($_SESSION["role"] ?? ""));

if (!in_array($role, ["admin", "administrator"])) {
    header("Location: login.php");
    exit;
}

// Database Connection
require_once __DIR__ . "/config/database.php";

$message = "";

// Add Default Departments Automatically
$defaultDepartments = [
    "Cardiology",
    "Neurology",
    "Dermatology",
    "Pediatrics",
    "Orthopedics",
    "Gynecology",
    "General Medicine",
    "Surgery",
    "Oncology",
    "ENT"
];

foreach ($defaultDepartments as $departmentName) {

    $check = $conn->prepare(
        "SELECT department_id FROM departments
         WHERE LOWER(department_name) = LOWER(?)"
    );

    $check->execute([$departmentName]);

    if (!$check->fetch()) {
        $insert = $conn->prepare(
            "INSERT INTO departments (department_name)
             VALUES (?)"
        );

        $insert->execute([$departmentName]);
    }
}

// Add Doctor
if (isset($_POST["add_doctor"])) {

    $name = trim($_POST["name"]);
    $specialization = trim($_POST["specialization"]);
    $phone = trim($_POST["phone"]);

    $department_id = !empty($_POST["department_id"])
        ? (int)$_POST["department_id"]
        : null;

    $stmt = $conn->prepare(
        "INSERT INTO doctors
        (name, specialization, phone, department_id)
        VALUES (?, ?, ?, ?)"
    );

    $stmt->execute([
        $name,
        $specialization,
        $phone,
        $department_id
    ]);

    header("Location: doctors.php?added=1");
    exit;
}

// Update Doctor
if (isset($_POST["update_doctor"])) {

    $id = (int)$_POST["doctor_id"];
    $name = trim($_POST["name"]);
    $specialization = trim($_POST["specialization"]);
    $phone = trim($_POST["phone"]);

    $department_id = !empty($_POST["department_id"])
        ? (int)$_POST["department_id"]
        : null;

    $stmt = $conn->prepare(
        "UPDATE doctors
         SET name = ?, specialization = ?,
             phone = ?, department_id = ?
         WHERE doctor_id = ?"
    );

    $stmt->execute([
        $name,
        $specialization,
        $phone,
        $department_id,
        $id
    ]);

    header("Location: doctors.php?updated=1");
    exit;
}

// Delete Doctor
if (isset($_POST["delete_doctor"])) {

    $id = (int)$_POST["doctor_id"];

    try {

        $stmt = $conn->prepare(
            "DELETE FROM doctors WHERE doctor_id = ?"
        );

        $stmt->execute([$id]);

        header("Location: doctors.php?deleted=1");
        exit;

    } catch (PDOException $e) {

        $message = "Doctor cannot be deleted because related records exist.";
    }
}

// Edit Doctor
$edit_doctor = null;

if (isset($_GET["edit"])) {

    $id = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM doctors WHERE doctor_id = ?"
    );

    $stmt->execute([$id]);

    $edit_doctor = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Success Messages
if (isset($_GET["added"])) {
    $message = "Doctor added successfully!";
}

if (isset($_GET["updated"])) {
    $message = "Doctor updated successfully!";
}

if (isset($_GET["deleted"])) {
    $message = "Doctor deleted successfully!";
}

// Get Departments
$departments = $conn->query(
    "SELECT * FROM departments ORDER BY department_name"
)->fetchAll(PDO::FETCH_ASSOC);

// Search Doctors
$search = trim($_GET["search"] ?? "");

$sql = "SELECT doctors.*, departments.department_name
        FROM doctors
        LEFT JOIN departments
        ON doctors.department_id = departments.department_id";

if ($search !== "") {

    $sql .= " WHERE doctors.name LIKE ?
              OR doctors.specialization LIKE ?
              OR doctors.phone LIKE ?
              OR departments.department_name LIKE ?";

    $stmt = $conn->prepare(
        $sql . " ORDER BY doctors.doctor_id DESC"
    );

    $like = "%$search%";

    $stmt->execute([
        $like,
        $like,
        $like,
        $like
    ]);

} else {

    $stmt = $conn->query(
        $sql . " ORDER BY doctors.doctor_id DESC"
    );
}

$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total Doctors
$totalDoctors = $conn->query(
    "SELECT COUNT(*) FROM doctors"
)->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Doctor Management | Hospital System</title>

<link rel="stylesheet" href="css/style.css">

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

.stats {
    display: flex;
    gap: 20px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    flex: 1;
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

input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #d7e0e8;
    border-radius: 7px;
    outline: none;
    font-size: 14px;
}

input:focus, select:focus {
    border-color: #24658a;
}

.full {
    grid-column: 1 / -1;
}

.btn {
    padding: 11px 20px;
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

.btn-primary:hover {
    background: #105477;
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
    min-width: 700px;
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

    .stats {
        flex-direction: column;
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

    .search-box {
        flex-wrap: wrap;
    }
}

</style>

</head>

<body>

<!-- Sidebar -->

<div class="sidebar">

    <div class="logo">Hospital System</div>

    <a href="index.php">Dashboard</a>
    <a href="patients.php">Patients</a>
    <a href="doctors.php" class="active">Doctors</a>
    <a href="appointments.php">Appointments</a>
    <a href="departments.php">Departments</a>
    <a href="medical_records.php">Medical Records</a>
    <a href="treatments.php">Treatments</a>
    <a href="billing.php">Billing</a>
    <a href="bills.php">Bills</a>
    <a href="payments.php">Payments</a>
    <a href="users.php">Users</a>
    <a href="roles.php">Roles</a>
    <a href="reports.php">Reports</a>
    <a href="logout.php">Logout</a>

</div>

<!-- Main Content -->

<div class="main">

    <div class="topbar">

        <div>
            <h1>Doctor Management</h1>
            <p>Manage hospital doctors and departments</p>
        </div>

        <a href="index.php" class="back-link">
            ← Back to Dashboard
        </a>

    </div>

    <!-- Messages -->

    <?php if ($message): ?>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>

    <!-- Total Doctors -->

    <div class="stats">

        <div class="stat-card">

            <h3>Total Doctors</h3>

            <h2>
                <?php echo (int)$totalDoctors; ?>
            </h2>

        </div>

    </div>

    <!-- Add/Edit Doctor Form -->

    <div class="card">

        <h2 class="section-title">

            <?php
            echo $edit_doctor
                ? "Edit Doctor"
                : "Add New Doctor";
            ?>

        </h2>

        <form method="POST">

            <?php if ($edit_doctor): ?>

                <input
                    type="hidden"
                    name="doctor_id"
                    value="<?php echo (int)$edit_doctor["doctor_id"]; ?>"
                >

            <?php endif; ?>

            <div class="form-grid">

                <!-- Doctor Name -->

                <div class="form-group">

                    <label>Doctor Name</label>

                    <input
                        type="text"
                        name="name"
                        placeholder="Enter doctor name"
                        value="<?php echo htmlspecialchars($edit_doctor["name"] ?? ""); ?>"
                        required
                    >

                </div>

                <!-- Specialization -->

                <div class="form-group">

                    <label>Specialization</label>

                    <input
                        type="text"
                        name="specialization"
                        placeholder="Enter specialization"
                        value="<?php echo htmlspecialchars($edit_doctor["specialization"] ?? ""); ?>"
                    >

                </div>

                <!-- Phone Number -->

                <div class="form-group">

                    <label>Phone Number</label>

                    <input
                        type="text"
                        name="phone"
                        placeholder="Enter phone number"
                        value="<?php echo htmlspecialchars($edit_doctor["phone"] ?? ""); ?>"
                    >

                </div>

                <!-- Department -->

                <div class="form-group">

                    <label>Department</label>

                    <select name="department_id" required>

                        <option value="">Select Department</option>

                        <?php foreach ($departments as $department): ?>

                            <option
                                value="<?php echo (int)$department["department_id"]; ?>"
                                <?php
                                if (
                                    ($edit_doctor["department_id"] ?? "") ==
                                    $department["department_id"]
                                ) {
                                    echo "selected";
                                }
                                ?>
                            >

                                <?php
                                echo htmlspecialchars(
                                    $department["department_name"]
                                );
                                ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Buttons -->

                <div class="form-group full">

                    <?php if ($edit_doctor): ?>

                        <button
                            type="submit"
                            name="update_doctor"
                            class="btn btn-primary"
                        >
                            Update Doctor
                        </button>

                        <a href="doctors.php" class="btn btn-gray">
                            Cancel
                        </a>

                    <?php else: ?>

                        <button
                            type="submit"
                            name="add_doctor"
                            class="btn btn-primary"
                        >
                            + Add Doctor
                        </button>

                    <?php endif; ?>

                </div>

            </div>

        </form>

    </div>

    <!-- Doctor Records -->

    <div class="card">

        <h2 class="section-title">Doctor Records</h2>

        <!-- Search -->

        <form method="GET" class="search-box">

            <input
                type="text"
                name="search"
                placeholder="Search doctor or department..."
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <button type="submit" class="btn btn-primary">
                Search
            </button>

            <a href="doctors.php" class="btn btn-gray">
                Reset
            </a>

        </form>

        <!-- Table -->

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Specialization</th>
                        <th>Phone</th>
                        <th>Department</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (count($doctors) > 0): ?>

                        <?php foreach ($doctors as $doctor): ?>

                            <tr>

                                <td>
                                    <?php echo (int)$doctor["doctor_id"]; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($doctor["name"] ?? ""); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($doctor["specialization"] ?? ""); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($doctor["phone"] ?? ""); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($doctor["department_name"] ?? "Not Assigned"); ?>
                                </td>

                                <td>

                                    <div class="actions">

                                        <!-- Edit -->

                                        <a
                                            class="btn btn-edit"
                                            href="doctors.php?edit=<?php echo (int)$doctor["doctor_id"]; ?>"
                                        >
                                            Edit
                                        </a>

                                        <!-- Delete -->

                                        <form
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this doctor?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="doctor_id"
                                                value="<?php echo (int)$doctor["doctor_id"]; ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="delete_doctor"
                                                class="btn btn-delete"
                                            >
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="6" style="text-align:center;">
                                No doctors found.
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
