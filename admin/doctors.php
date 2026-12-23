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

// Add doctor
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_doctor"])) {

    $name = trim($_POST["name"] ?? "");
    $specialization = trim($_POST["specialization"] ?? "");
    $department_id = (int)($_POST["department_id"] ?? 0);
    $phone = trim($_POST["phone"] ?? "");

    if ($name === "" || $specialization === "" || $department_id <= 0) {
        $message = "Please fill in all required fields.";
    } else {

        $check = $conn->prepare(
            "SELECT department_id FROM departments WHERE department_id = ?"
        );
        $check->execute([$department_id]);

        if (!$check->fetch()) {
            $message = "Please select a valid department.";
        } else {

            $stmt = $conn->prepare(
                "INSERT INTO doctors (name, specialization, department_id, phone)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->execute([
                $name,
                $specialization,
                $department_id,
                $phone
            ]);

            $message = "Doctor added successfully.";
        }
    }
}

// Update doctor
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_doctor"])) {

    $doctor_id = (int)($_POST["doctor_id"] ?? 0);
    $name = trim($_POST["name"] ?? "");
    $specialization = trim($_POST["specialization"] ?? "");
    $department_id = (int)($_POST["department_id"] ?? 0);
    $phone = trim($_POST["phone"] ?? "");

    if ($doctor_id <= 0 || $name === "" || $specialization === "" || $department_id <= 0) {
        $message = "Please enter valid doctor details.";
    } else {

        $check = $conn->prepare(
            "SELECT department_id FROM departments WHERE department_id = ?"
        );
        $check->execute([$department_id]);

        if (!$check->fetch()) {
            $message = "Please select a valid department.";
        } else {

            $stmt = $conn->prepare(
                "UPDATE doctors
                 SET name = ?, specialization = ?, department_id = ?, phone = ?
                 WHERE doctor_id = ?"
            );

            $stmt->execute([
                $name,
                $specialization,
                $department_id,
                $phone,
                $doctor_id
            ]);

            $message = "Doctor updated successfully.";
        }
    }
}

// Delete doctor
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_doctor"])) {

    $doctor_id = (int)($_POST["doctor_id"] ?? 0);

    if ($doctor_id > 0) {
        try {
            $stmt = $conn->prepare(
                "DELETE FROM doctors WHERE doctor_id = ?"
            );

            $stmt->execute([$doctor_id]);

            $message = $stmt->rowCount() > 0
                ? "Doctor deleted successfully."
                : "Doctor not found.";

        } catch (PDOException $e) {
            $message = "This doctor cannot be deleted because related records exist.";
        }
    } else {
        $message = "Invalid doctor.";
    }
}

// Get departments
$departments = $conn->query(
    "SELECT department_id, department_name
     FROM departments
     ORDER BY department_name"
)->fetchAll(PDO::FETCH_ASSOC);

// Search doctors
$search = trim($_GET["search"] ?? "");

$sql = "SELECT d.doctor_id, d.name, d.specialization,
               d.phone, d.department_id,
               dep.department_name
        FROM doctors d
        LEFT JOIN departments dep
        ON d.department_id = dep.department_id";

if ($search !== "") {
    $sql .= " WHERE d.name LIKE ?
              OR d.specialization LIKE ?
              OR d.phone LIKE ?
              OR dep.department_name LIKE ?";
}

$sql .= " ORDER BY d.doctor_id DESC";

$stmt = $conn->prepare($sql);

if ($search !== "") {
    $term = "%" . $search . "%";
    $stmt->execute([$term, $term, $term, $term]);
} else {
    $stmt->execute();
}

$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total doctors
$totalDoctors = $conn->query(
    "SELECT COUNT(*) FROM doctors"
)->fetchColumn();

// Edit doctor
$editDoctor = null;

if (isset($_GET["edit"])) {
    $edit_id = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM doctors WHERE doctor_id = ?"
    );

    $stmt->execute([$edit_id]);
    $editDoctor = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin - Doctors Management</title>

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

        input, select {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 5px;
            margin-bottom: 10px;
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

        table {
            width: 100%;
            min-width: 650px;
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
            margin-bottom: 18px;
        }

        .search-form input {
            flex: 1;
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
    <a href="doctors.php" class="active">Doctors</a>
    <a href="departments.php">Departments</a>
    <a href="patients.php">Patients</a>
    <a href="appointments.php">Appointments</a>
    <a href="../roles.php">Roles</a>
    <a href="reports.php">Reports</a>
    <a href="../activity_logs.php">Activity Logs</a>
    <a href="../settings.php">Settings</a>
    <a href="../logout.php">Logout</a>

</div>

<div class="main">

    <h2>Doctors Management</h2>
    <p>Manage hospital doctors and their departments.</p>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="box">
        <h3>Total Doctors: <?php echo $totalDoctors; ?></h3>
    </div>

    <div class="box">

        <h3>
            <?php echo $editDoctor ? "Update Doctor" : "Add New Doctor"; ?>
        </h3>

        <form method="POST">

            <?php if ($editDoctor): ?>
                <input type="hidden" name="doctor_id"
                       value="<?php echo (int)$editDoctor["doctor_id"]; ?>">
            <?php endif; ?>

            <label>Doctor Name</label>
            <input type="text" name="name" maxlength="100"
                   value="<?php echo htmlspecialchars($editDoctor["name"] ?? ""); ?>"
                   required>

            <label>Specialization</label>
            <input type="text" name="specialization" maxlength="100"
                   value="<?php echo htmlspecialchars($editDoctor["specialization"] ?? ""); ?>"
                   required>

            <label>Department</label>

            <select name="department_id" required>
                <option value="">Select Department</option>

                <?php foreach ($departments as $department): ?>
                    <option value="<?php echo (int)$department["department_id"]; ?>"
                        <?php echo (
                            isset($editDoctor["department_id"]) &&
                            $editDoctor["department_id"] == $department["department_id"]
                        ) ? "selected" : ""; ?>>

                        <?php echo htmlspecialchars($department["department_name"]); ?>

                    </option>
                <?php endforeach; ?>

            </select>

            <label>Phone</label>
            <input type="text" name="phone" maxlength="20"
                   value="<?php echo htmlspecialchars($editDoctor["phone"] ?? ""); ?>">

            <?php if ($editDoctor): ?>

                <button type="submit" name="update_doctor">
                    Update Doctor
                </button>

                <a href="doctors.php" class="edit-btn cancel-btn">
                    Cancel
                </a>

            <?php else: ?>

                <button type="submit" name="add_doctor">
                    Add Doctor
                </button>

            <?php endif; ?>

        </form>

    </div>

    <div class="box">

        <h3>All Doctors</h3>

        <form method="GET" class="search-form">

            <input type="text" name="search"
                   placeholder="Search doctor..."
                   value="<?php echo htmlspecialchars($search); ?>">

            <button type="submit">Search</button>

            <a href="doctors.php" class="edit-btn cancel-btn">
                Reset
            </a>

        </form>

        <table>

            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Specialization</th>
                <th>Department</th>
                <th>Phone</th>
                <th>Actions</th>
            </tr>

            <?php if (count($doctors) > 0): ?>

                <?php foreach ($doctors as $doctor): ?>

                    <tr>

                        <td><?php echo (int)$doctor["doctor_id"]; ?></td>

                        <td><?php echo htmlspecialchars($doctor["name"] ?? ""); ?></td>

                        <td><?php echo htmlspecialchars($doctor["specialization"] ?? ""); ?></td>

                        <td><?php echo htmlspecialchars($doctor["department_name"] ?? "N/A"); ?></td>

                        <td><?php echo htmlspecialchars($doctor["phone"] ?? ""); ?></td>

                        <td>

                            <a class="edit-btn"
                               href="doctors.php?edit=<?php echo (int)$doctor["doctor_id"]; ?>">
                                Edit
                            </a>

                            <form method="POST" class="action-form"
                                  onsubmit="return confirm('Delete this doctor?');">

                                <input type="hidden" name="doctor_id"
                                       value="<?php echo (int)$doctor["doctor_id"]; ?>">

                                <button type="submit" name="delete_doctor"
                                        class="delete-btn">
                                    Delete
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6">No doctors found.</td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

</div>

</body>
</html>
