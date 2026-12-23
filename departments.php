<?php
session_start();

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Check Admin role
$role = strtolower(trim($_SESSION["role"] ?? ""));

if (!in_array($role, ["admin", "administrator"])) {
    header("Location: login.php");
    exit;
}

// Database connection
require_once __DIR__ . "/config/database.php";
?>
<?php
$message = "";

// Add Department
if (isset($_POST["add_department"])) {

    $name = trim($_POST["department_name"]);
    $description = trim($_POST["description"]);

    $stmt = $conn->prepare(
        "INSERT INTO departments (department_name, description)
         VALUES (?, ?)"
    );

    $stmt->execute([$name, $description]);

    header("Location: departments.php?added=1");
    exit;
}

// Update Department
if (isset($_POST["update_department"])) {

    $id = (int)$_POST["department_id"];
    $name = trim($_POST["department_name"]);
    $description = trim($_POST["description"]);

    $stmt = $conn->prepare(
        "UPDATE departments
         SET department_name = ?, description = ?
         WHERE department_id = ?"
    );

    $stmt->execute([$name, $description, $id]);

    header("Location: departments.php?updated=1");
    exit;
}

// Delete Department
if (isset($_POST["delete_department"])) {

    $id = (int)$_POST["department_id"];

    try {

        $stmt = $conn->prepare(
            "DELETE FROM departments WHERE department_id = ?"
        );

        $stmt->execute([$id]);

        header("Location: departments.php?deleted=1");
        exit;

    } catch (PDOException $e) {
        $message = "Department cannot be deleted because doctors are assigned to it.";
    }
}

// Edit Department
$editDepartment = null;

if (isset($_GET["edit"])) {

    $id = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM departments WHERE department_id = ?"
    );

    $stmt->execute([$id]);
    $editDepartment = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Messages
if (isset($_GET["added"])) {
    $message = "Department added successfully!";
}

if (isset($_GET["updated"])) {
    $message = "Department updated successfully!";
}

if (isset($_GET["deleted"])) {
    $message = "Department deleted successfully!";
}

// Search Departments
$search = trim($_GET["search"] ?? "");

if ($search !== "") {

    $stmt = $conn->prepare(
        "SELECT * FROM departments
         WHERE department_name LIKE ?
         OR description LIKE ?
         ORDER BY department_id DESC"
    );

    $like = "%$search%";
    $stmt->execute([$like, $like]);

} else {

    $stmt = $conn->query(
        "SELECT * FROM departments ORDER BY department_id DESC"
    );
}

$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total Departments
$totalDepartments = $conn->query(
    "SELECT COUNT(*) FROM departments"
)->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Department Management | Hospital System</title>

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

input, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #d7e0e8;
    border-radius: 7px;
    outline: none;
    font-size: 14px;
    font-family: Arial, sans-serif;
}

input:focus, textarea:focus {
    border-color: #24658a;
}

textarea {
    resize: vertical;
    min-height: 100px;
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
    min-width: 650px;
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
    <a href="patients.php">Patients</a>
    <a href="doctors.php">Doctors</a>
    <a href="appointments.php">Appointments</a>
    <a href="departments.php" class="active">Departments</a>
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
            <h1>Department Management</h1>
            <p>Manage hospital departments</p>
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
            <h3>Total Departments</h3>
            <h2><?php echo (int)$totalDepartments; ?></h2>
        </div>

    </div>

    <div class="card">

        <h2 class="section-title">
            <?php echo $editDepartment ? "Edit Department" : "Add New Department"; ?>
        </h2>

        <form method="POST">

            <?php if ($editDepartment): ?>

                <input type="hidden" name="department_id"
                       value="<?php echo (int)$editDepartment["department_id"]; ?>">

            <?php endif; ?>

            <div class="form-grid">

                <div class="form-group full">

                    <label>Department Name</label>

                    <input type="text" name="department_name"
                           placeholder="Enter department name"
                           value="<?php echo htmlspecialchars($editDepartment["department_name"] ?? ""); ?>"
                           required>

                </div>

                <div class="form-group full">

                    <label>Description</label>

                    <textarea name="description"
                              placeholder="Enter department description"><?php echo htmlspecialchars($editDepartment["description"] ?? ""); ?></textarea>

                </div>

                <div class="form-group full">

                    <?php if ($editDepartment): ?>

                        <button type="submit" name="update_department"
                                class="btn btn-primary">
                            Update Department
                        </button>

                        <a href="departments.php" class="btn btn-gray">
                            Cancel
                        </a>

                    <?php else: ?>

                        <button type="submit" name="add_department"
                                class="btn btn-primary">
                            + Add Department
                        </button>

                    <?php endif; ?>

                </div>

            </div>

        </form>

    </div>

    <div class="card">

        <h2 class="section-title">Department Records</h2>

        <form method="GET" class="search-box">

            <input type="text" name="search"
                   placeholder="Search department..."
                   value="<?php echo htmlspecialchars($search); ?>">

            <button type="submit" class="btn btn-primary">
                Search
            </button>

            <a href="departments.php" class="btn btn-gray">
                Reset
            </a>

        </form>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Department Name</th>
                        <th>Description</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($departments) > 0): ?>

                    <?php foreach ($departments as $department): ?>

                        <tr>

                            <td>
                                <?php echo (int)$department["department_id"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($department["department_name"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($department["description"] ?? ""); ?>
                            </td>

                            <td>

                                <div class="actions">

                                    <a class="btn btn-edit"
                                       href="departments.php?edit=<?php echo (int)$department["department_id"]; ?>">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          onsubmit="return confirm('Are you sure you want to delete this department?');">

                                        <input type="hidden" name="department_id"
                                               value="<?php echo (int)$department["department_id"]; ?>">

                                        <button type="submit"
                                                name="delete_department"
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
                        <td colspan="4" style="text-align:center;">
                            No departments found.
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
