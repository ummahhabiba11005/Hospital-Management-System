<?php
session_start();

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Allow Admin, Administrator and Receptionist
$role = strtolower(trim($_SESSION["role"] ?? ""));

$allowedRoles = [
    "admin"
    "administrator",
    "receptionist"
];

if (!in_array($role, $allowedRoles, true)) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/config/database.php";

$message = "";
$editPatient = null;

// Add Patient
if (isset($_POST['add_patient'])) {

    $name = trim($_POST['name']);
    $age = (int) $_POST['age'];
    $gender = $_POST['gender'];
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    $sql = "INSERT INTO patients (name, age, gender, phone, address)
            VALUES (?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$name, $age, $gender, $phone, $address]);

    header("Location: patients.php?success=1");
    exit;
}

// Update Patient
if (isset($_POST['update_patient'])) {

    $id = (int) $_POST['patient_id'];
    $name = trim($_POST['name']);
    $age = (int) $_POST['age'];
    $gender = $_POST['gender'];
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    $sql = "UPDATE patients
            SET name = ?, age = ?, gender = ?, phone = ?, address = ?
            WHERE patient_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$name, $age, $gender, $phone, $address, $id]);

    header("Location: patients.php?updated=1");
    exit;
}

// Delete Patient
if (isset($_POST['delete_patient'])) {

    $id = (int) $_POST['patient_id'];

    try {
        $stmt = $conn->prepare(
            "DELETE FROM patients WHERE patient_id = ?"
        );

        $stmt->execute([$id]);

        header("Location: patients.php?deleted=1");
        exit;

    } catch (PDOException $e) {
        $message = "Patient cannot be deleted because related records exist.";
    }
}

// Edit Patient
if (isset($_GET['edit'])) {

    $id = (int) $_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT * FROM patients WHERE patient_id = ?"
    );

    $stmt->execute([$id]);
    $editPatient = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Messages
if (isset($_GET['success'])) {
    $message = "Patient added successfully!";
}

if (isset($_GET['updated'])) {
    $message = "Patient updated successfully!";
}

if (isset($_GET['deleted'])) {
    $message = "Patient deleted successfully!";
}

// Search Patients
$search = trim($_GET['search'] ?? '');

if ($search !== '') {

    $stmt = $conn->prepare(
        "SELECT * FROM patients
         WHERE name LIKE ?
         OR phone LIKE ?
         ORDER BY patient_id DESC"
    );

    $stmt->execute(["%$search%", "%$search%"]);

} else {

    $stmt = $conn->query(
        "SELECT * FROM patients ORDER BY patient_id DESC"
    );
}

$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total Patients
$totalPatients = $conn->query(
    "SELECT COUNT(*) FROM patients"
)->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Patient Management | Hospital System</title>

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
    margin-bottom: 30px;
    gap: 15px;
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

input, select, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #d7e0e8;
    border-radius: 7px;
    outline: none;
    font-size: 14px;
}

input:focus, select:focus, textarea:focus {
    border-color: #24658a;
}

textarea {
    resize: vertical;
    min-height: 80px;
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
    max-width: 500px;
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
    min-width: 750px;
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
}

</style>

<link rel="stylesheet" href="css/style.css">

</head>

<body>

<div class="sidebar">

    <div class="logo">Hospital System</div>

    <a href="index.php">Dashboard</a>
    <a href="patients.php" class="active">Patients</a>
    <a href="doctors.php">Doctors</a>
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

<div class="main">

    <div class="topbar">

        <div>
            <h1>Patient Management</h1>
            <p>Manage hospital patient information</p>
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

    <div class="stats">

        <div class="stat-card">
            <h3>Total Patients</h3>
            <h2><?php echo (int)$totalPatients; ?></h2>
        </div>

    </div>

    <div class="card">

        <h2 class="section-title">
            <?php echo $editPatient ? "Edit Patient" : "Add New Patient"; ?>
        </h2>

        <form method="POST">

            <?php if ($editPatient): ?>

                <input type="hidden" name="patient_id"
                       value="<?php echo (int)$editPatient['patient_id']; ?>">

            <?php endif; ?>

            <div class="form-grid">

                <div class="form-group">
                    <label>Patient Name</label>
                    <input type="text" name="name"
                           placeholder="Enter patient name"
                           value="<?php echo htmlspecialchars($editPatient['name'] ?? ''); ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>Age</label>
                    <input type="number" name="age"
                           min="0" max="120"
                           placeholder="Enter age"
                           value="<?php echo htmlspecialchars($editPatient['age'] ?? ''); ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>Gender</label>

                    <select name="gender" required>
                        <option value="">Select Gender</option>

                        <option value="Male"
                            <?php echo (($editPatient['gender'] ?? '') === 'Male') ? 'selected' : ''; ?>>
                            Male
                        </option>

                        <option value="Female"
                            <?php echo (($editPatient['gender'] ?? '') === 'Female') ? 'selected' : ''; ?>>
                            Female
                        </option>

                        <option value="Other"
                            <?php echo (($editPatient['gender'] ?? '') === 'Other') ? 'selected' : ''; ?>>
                            Other
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone"
                           placeholder="Enter phone number"
                           value="<?php echo htmlspecialchars($editPatient['phone'] ?? ''); ?>"
                           required>
                </div>

                <div class="form-group full">
                    <label>Address</label>
                    <textarea name="address"
                              placeholder="Enter patient address"
                              required><?php echo htmlspecialchars($editPatient['address'] ?? ''); ?></textarea>
                </div>

                <div class="form-group full">

                    <?php if ($editPatient): ?>

                        <button type="submit" name="update_patient"
                                class="btn btn-primary">
                            Update Patient
                        </button>

                        <a href="patients.php" class="btn btn-gray">
                            Cancel
                        </a>

                    <?php else: ?>

                        <button type="submit" name="add_patient"
                                class="btn btn-primary">
                            + Add Patient
                        </button>

                    <?php endif; ?>

                </div>

            </div>

        </form>

    </div>

    <div class="card">

        <h2 class="section-title">Patient Records</h2>

        <form method="GET" class="search-box">

            <input type="text" name="search"
                   placeholder="Search by name or phone..."
                   value="<?php echo htmlspecialchars($search); ?>">

            <button type="submit" class="btn btn-primary">
                Search
            </button>

            <a href="patients.php" class="btn btn-gray">
                Reset
            </a>

        </form>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Age</th>
                        <th>Gender</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($patients) > 0): ?>

                    <?php foreach ($patients as $patient): ?>

                        <tr>

                            <td><?php echo (int)$patient['patient_id']; ?></td>

                            <td><?php echo htmlspecialchars($patient['name'] ?? ''); ?></td>

                            <td><?php echo htmlspecialchars($patient['age'] ?? ''); ?></td>

                            <td><?php echo htmlspecialchars($patient['gender'] ?? ''); ?></td>

                            <td><?php echo htmlspecialchars($patient['phone'] ?? ''); ?></td>

                            <td><?php echo htmlspecialchars($patient['address'] ?? ''); ?></td>

                            <td>
                                <div class="actions">

                                    <a class="btn btn-edit"
                                       href="patients.php?edit=<?php echo (int)$patient['patient_id']; ?>">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          onsubmit="return confirm('Are you sure you want to delete this patient?');">

                                        <input type="hidden" name="patient_id"
                                               value="<?php echo (int)$patient['patient_id']; ?>">

                                        <button type="submit"
                                                name="delete_patient"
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
                            No patients found.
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
