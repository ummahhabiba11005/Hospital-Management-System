<?php
session_start();

require_once __DIR__ . "/../config/database.php";

// Login check
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

// Admin role check
$role = strtolower(trim($_SESSION["role"] ?? ""));

if (!in_array($role, ["admin", "administrator"], true)) {
    header("Location: ../login.php");
    exit;
}

$message = "";

// Add department
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_department"])) {

    $department_name = trim($_POST["department_name"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if ($department_name === "") {
        $message = "Please enter department name.";
    } else {

        $stmt = $conn->prepare(
            "INSERT INTO departments (department_name, description)
             VALUES (?, ?)"
        );

        $stmt->execute([$department_name, $description]);

        $message = "Department added successfully.";
    }
}

// Update department
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_department"])) {

    $department_id = (int)($_POST["department_id"] ?? 0);
    $department_name = trim($_POST["department_name"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if ($department_id <= 0 || $department_name === "") {
        $message = "Please enter valid department details.";
    } else {

        $stmt = $conn->prepare(
            "UPDATE departments
             SET department_name = ?, description = ?
             WHERE department_id = ?"
        );

        $stmt->execute([
            $department_name,
            $description,
            $department_id
        ]);

        $message = $stmt->rowCount() >= 0
            ? "Department update request completed."
            : "Department could not be updated.";
    }
}

// Delete department
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_department"])) {

    $department_id = (int)($_POST["department_id"] ?? 0);

    if ($department_id > 0) {
        try {

            $stmt = $conn->prepare(
                "DELETE FROM departments WHERE department_id = ?"
            );

            $stmt->execute([$department_id]);

            $message = $stmt->rowCount() > 0
                ? "Department deleted successfully."
                : "Department not found.";

        } catch (PDOException $e) {
            $message = "This department cannot be deleted because doctors are linked to it.";
        }
    } else {
        $message = "Invalid department.";
    }
}

// Search
$search = trim($_GET["search"] ?? "");

// Get departments
$sql = "SELECT department_id, department_name, description
        FROM departments";

if ($search !== "") {
    $sql .= " WHERE department_name LIKE ? OR description LIKE ?";
}

$sql .= " ORDER BY department_id DESC";

$stmt = $conn->prepare($sql);

if ($search !== "") {
    $term = "%" . $search . "%";
    $stmt->execute([$term, $term]);
} else {
    $stmt->execute();
}

$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total departments
$totalDepartments = $conn->query(
    "SELECT COUNT(*) FROM departments"
)->fetchColumn();

// Edit department
$editDepartment = null;

if (isset($_GET["edit"])) {

    $edit_id = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM departments WHERE department_id = ?"
    );

    $stmt->execute([$edit_id]);

    $editDepartment = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin - Departments Management</title>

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
            background: #123b55;
            color: white;
            position: fixed;
            padding: 25px 15px;
            overflow-y: auto;
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 30px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 12px;
            margin: 7px 0;
            border-radius: 5px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #246080;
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
            overflow-x: auto;
        }

        h2, h3 {
            color: #123b55;
            margin-top: 0;
        }

        label {
            display: block;
            margin: 12px 0 6px;
            font-weight: bold;
        }

        input, textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 5px;
            margin-bottom: 10px;
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        button, .edit-btn {
            background: #246080;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .delete-btn {
            background: #c0392b;
        }

        .cancel-btn {
            background: #64748b;
        }

        .message {
            background: #dbeafe;
            color: #123b55;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 18px;
        }

        .search-form input {
            flex: 1;
        }

        table {
            width: 100%;
            min-width: 600px;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #eaf1f8;
            color: #123b55;
        }

        .action-form {
            display: inline-block;
        }

        @media (max-width: 750px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main {
                margin-left: 0;
                padding: 15px;
            }
        }
    </style>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="sidebar">

    <h2>Admin Panel</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="users.php">Users Management</a>
    <a href="doctors.php">Doctors</a>
    <a href="departments.php" class="active">Departments</a>
    <a href="patients.php">Patients</a>
    <a href="appointments.php">Appointments</a>
    <a href="../roles.php">Roles</a>
    <a href="reports.php">Reports</a>
    <a href="../activity_logs.php">Activity Logs</a>
    <a href="../settings.php">Settings</a>
    <a href="../logout.php">Logout</a>

</div>

<div class="main">

    <h2>Departments Management</h2>
    <p>Manage hospital departments and their descriptions.</p>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="box">
        <h3>Total Departments: <?php echo $totalDepartments; ?></h3>
    </div>

    <div class="box">

        <h3>
            <?php echo $editDepartment ? "Update Department" : "Add New Department"; ?>
        </h3>

        <form method="POST">

            <?php if ($editDepartment): ?>
                <input type="hidden" name="department_id"
                       value="<?php echo (int)$editDepartment["department_id"]; ?>">
            <?php endif; ?>

            <label>Department Name</label>

            <input
                type="text"
                name="department_name"
                maxlength="100"
                value="<?php echo htmlspecialchars($editDepartment["department_name"] ?? ""); ?>"
                required
            >

            <label>Description</label>

            <textarea name="description"><?php
                echo htmlspecialchars($editDepartment["description"] ?? "");
            ?></textarea>

            <?php if ($editDepartment): ?>

                <button type="submit" name="update_department">
                    Update Department
                </button>

                <a href="departments.php" class="edit-btn cancel-btn">
                    Cancel
                </a>

            <?php else: ?>

                <button type="submit" name="add_department">
                    Add Department
                </button>

            <?php endif; ?>

        </form>

    </div>

    <div class="box">

        <h3>All Departments</h3>

        <form method="GET" class="search-form">

            <input
                type="text"
                name="search"
                placeholder="Search department..."
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <button type="submit">Search</button>

            <a href="departments.php" class="edit-btn cancel-btn">
                Reset
            </a>

        </form>

        <table>

            <tr>
                <th>ID</th>
                <th>Department Name</th>
                <th>Description</th>
                <th>Actions</th>
            </tr>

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

                            <a class="edit-btn"
                               href="departments.php?edit=<?php echo (int)$department["department_id"]; ?>">
                                Edit
                            </a>

                            <form method="POST" class="action-form"
                                  onsubmit="return confirm('Delete this department?');">

                                <input type="hidden" name="department_id"
                                       value="<?php echo (int)$department["department_id"]; ?>">

                                <button type="submit"
                                        name="delete_department"
                                        class="delete-btn">
                                    Delete
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="4">No departments found.</td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

</div>

</body>
</html>
