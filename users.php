<?php
session_start();

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Check Admin role
$currentRole = strtolower(trim($_SESSION["role"] ?? ""));

if (!in_array($currentRole, ["admin", "administrator"])) {
    header("Location: login.php");
    exit;
}

// Database connection
require_once __DIR__ . "/config/database.php";

$message = "";

$editUser = null;

// Get Roles
$roles = $conn->query("
    SELECT role_id, role_name FROM roles ORDER BY role_name
")->fetchAll(PDO::FETCH_ASSOC);

// Add User
if (isset($_POST["add_user"])) {

    $name = trim($_POST["name"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $role_id = $_POST["role_id"] ?? "";

    if ($name === "" || $username === "" || strlen($password) < 8 || $role_id === "") {
        $message = "Please fill all fields. Password must be at least 8 characters.";
    } else {
        try {
            $stmt = $conn->prepare("
                INSERT INTO users (name, username, password, role_id)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->execute([
                $name,
                $username,
                password_hash($password, PASSWORD_DEFAULT),
                $role_id
            ]);

            $message = "User Added Successfully!";

        } catch (PDOException $e) {
            $message = ($e->getCode() == "23000")
                ? "This username already exists."
                : "Database Error: " . $e->getMessage();
        }
    }
}

// Update User
if (isset($_POST["update_user"])) {

    $user_id = $_POST["user_id"] ?? "";
    $name = trim($_POST["name"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $role_id = $_POST["role_id"] ?? "";

    if ($name === "" || $username === "" || $role_id === "") {
        $message = "Please fill all required fields.";
    } elseif ($password !== "" && strlen($password) < 8) {
        $message = "New password must be at least 8 characters.";
    } else {
        try {
            if ($password !== "") {
                $stmt = $conn->prepare("
                    UPDATE users
                    SET name = ?, username = ?, password = ?, role_id = ?
                    WHERE user_id = ?
                ");

                $stmt->execute([
                    $name,
                    $username,
                    password_hash($password, PASSWORD_DEFAULT),
                    $role_id,
                    $user_id
                ]);
            } else {
                $stmt = $conn->prepare("
                    UPDATE users
                    SET name = ?, username = ?, role_id = ?
                    WHERE user_id = ?
                ");

                $stmt->execute([
                    $name,
                    $username,
                    $role_id,
                    $user_id
                ]);
            }

            $message = "User Updated Successfully!";

        } catch (PDOException $e) {
            $message = ($e->getCode() == "23000")
                ? "This username already exists."
                : "Database Error: " . $e->getMessage();
        }
    }
}

// Delete User
if (isset($_POST["delete_user"])) {

    $user_id = $_POST["user_id"] ?? "";

    if ($user_id == $_SESSION["user_id"]) {
        $message = "You cannot delete your own account.";
    } else {
        try {
            $stmt = $conn->prepare("
                DELETE FROM users WHERE user_id = ?
            ");

            $stmt->execute([$user_id]);

            $message = "User Deleted Successfully!";

        } catch (PDOException $e) {
            $message = "Unable to delete this user. Check related records.";
        }
    }
}

// Edit User
if (isset($_GET["edit"])) {

    $stmt = $conn->prepare("
        SELECT user_id, name, username, role_id
        FROM users
        WHERE user_id = ?
    ");

    $stmt->execute([$_GET["edit"]]);

    $editUser = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Search Users
$search = trim($_GET["search"] ?? "");

$sql = "
    SELECT u.user_id, u.name, u.username, u.role_id,
           r.role_name
    FROM users u
    LEFT JOIN roles r ON u.role_id = r.role_id
";

if ($search !== "") {
    $sql .= "
        WHERE u.name LIKE ?
        OR u.username LIKE ?
        OR r.role_name LIKE ?
    ";
}

$sql .= " ORDER BY u.user_id DESC";

$stmt = $conn->prepare($sql);

if ($search !== "") {
    $term = "%$search%";
    $stmt->execute([$term, $term, $term]);
} else {
    $stmt->execute();
}

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total Users
$totalUsers = $conn->query("
    SELECT COUNT(*) FROM users
")->fetchColumn();

?>

<!DOCTYPE html>
<html>
<head>

    <title>Users Management</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #333;
        }

        .sidebar {
            width: 240px;
            height: 100vh;
            background: #123b55;
            position: fixed;
            top: 0;
            left: 0;
            padding: 25px 15px;
            color: white;
            overflow-y: auto;
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 13px;
            margin-bottom: 8px;
            border-radius: 6px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #245d7d;
        }

        .main {
            margin-left: 240px;
            padding: 30px;
        }

        .topbar {
            background: white;
            padding: 18px 22px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .topbar h2 {
            margin: 0;
            color: #123b55;
        }

        .stats {
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 22px;
            border-radius: 8px;
            max-width: 300px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .stat-card h3 {
            color: #777;
            font-size: 14px;
            margin-top: 0;
        }

        .stat-card h2 {
            color: #123b55;
            margin-bottom: 0;
        }

        .container {
            background: white;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .container h3 {
            color: #123b55;
            margin-top: 0;
        }

        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        input, select {
            width: 100%;
            padding: 11px;
            margin-top: 7px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button {
            padding: 11px 18px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            color: white;
            margin-top: 15px;
        }

        .add {
            background: #198754;
        }

        .update {
            background: #0d6efd;
        }

        .delete {
            background: #dc3545;
            margin-top: 0;
        }

        .edit {
            background: #ffc107;
            color: black;
            padding: 8px 12px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
            margin-bottom: 5px;
        }

        .cancel {
            margin-left: 10px;
            color: #123b55;
            text-decoration: none;
        }

        .message {
            color: #198754;
            font-weight: bold;
        }

        .search-box {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .search-box input {
            margin: 0;
        }

        .search-box button {
            margin: 0;
            background: #123b55;
        }

        .search-box a {
            padding: 11px;
            color: #123b55;
            text-decoration: none;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #123b55;
            color: white;
        }

        tr:hover {
            background: #f5f8fa;
        }

        .delete-form {
            display: inline;
        }

        .hint {
            color: #777;
            font-size: 13px;
        }

        @media (max-width: 800px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .sidebar a {
                display: inline-block;
            }

            .main {
                margin-left: 0;
                padding: 15px;
            }

            .container {
                overflow-x: auto;
            }
        }
    </style>
<link rel="stylesheet" href="css/style.css">
</head>

<body>

<div class="sidebar">

    <h2>Hospital System</h2>

    <a href="index.php">Dashboard</a>
    <a href="patients.php">Patients</a>
    <a href="doctors.php">Doctors</a>
    <a href="departments.php">Departments</a>
    <a href="appointments.php">Appointments</a>
    <a href="medical_records.php">Medical Records</a>
    <a href="treatments.php">Treatments</a>
    <a href="billing.php">Billing</a>
    <a href="bills.php">Bills</a>
    <a href="payments.php">Payments</a>
    <a href="users.php" class="active">Users</a>
    <a href="roles.php">Roles</a>
    <a href="activity_logs.php">Activity Logs</a>
    <a href="logout.php">Logout</a>

</div>

<div class="main">

    <div class="topbar">
        <h2>Users Management</h2>
    </div>

    <div class="stats">

        <div class="stat-card">
            <h3>Total Users</h3>
            <h2><?php echo $totalUsers; ?></h2>
        </div>

    </div>

    <div class="container">

        <h3>
            <?php echo $editUser ? "Edit User" : "Add New User"; ?>
        </h3>

        <p class="message">
            <?php echo htmlspecialchars($message); ?>
        </p>

        <form method="POST">

            <?php if ($editUser): ?>

                <input type="hidden" name="user_id"
                    value="<?php echo htmlspecialchars($editUser["user_id"]); ?>">

            <?php endif; ?>

            <label>Full Name</label>

            <input type="text"
                name="name"
                placeholder="Enter full name"
                value="<?php echo htmlspecialchars($editUser["name"] ?? ""); ?>"
                required>

            <label>Username</label>

            <input type="text"
                name="username"
                placeholder="Enter username"
                value="<?php echo htmlspecialchars($editUser["username"] ?? ""); ?>"
                required>

            <label>Password</label>

            <input type="password"
                name="password"
                placeholder="<?php echo $editUser ? "Leave blank to keep current password" : "Enter password (minimum 8 characters)"; ?>"
                <?php echo $editUser ? "" : "required"; ?>>

            <?php if ($editUser): ?>
                <p class="hint">Leave password blank if you do not want to change it.</p>
            <?php endif; ?>

            <label>User Role</label>

            <select name="role_id" required>

                <option value="">Select Role</option>

                <?php foreach ($roles as $role): ?>

                    <option value="<?php echo $role["role_id"]; ?>"
                        <?php echo (($editUser["role_id"] ?? "") == $role["role_id"]) ? "selected" : ""; ?>>

                        <?php echo htmlspecialchars($role["role_name"]); ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <?php if ($editUser): ?>

                <button type="submit" name="update_user" class="update">
                    Update User
                </button>

                <a href="users.php" class="cancel">Cancel</a>

            <?php else: ?>

                <button type="submit" name="add_user" class="add">
                    Add User
                </button>

            <?php endif; ?>

        </form>

    </div>

    <div class="container">

        <h3>All Users</h3>

        <form method="GET" class="search-box">

            <input type="text"
                name="search"
                placeholder="Search by name, username or role..."
                value="<?php echo htmlspecialchars($search); ?>">

            <button type="submit">Search</button>

            <a href="users.php">Reset</a>

        </form>

        <table>

            <tr>
                <th>User ID</th>
                <th>Name</th>
                <th>Username</th>
                <th>Role</th>
                <th>Actions</th>
            </tr>

            <?php if (count($users) > 0): ?>

                <?php foreach ($users as $user): ?>

                    <tr>

                        <td>
                            <?php echo htmlspecialchars($user["user_id"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($user["name"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($user["username"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($user["role_name"] ?? "Not Assigned"); ?>
                        </td>

                        <td>

                            <a class="edit"
                                href="users.php?edit=<?php echo urlencode($user["user_id"]); ?>">
                                Edit
                            </a>

                            <?php if ($user["user_id"] != $_SESSION["user_id"]): ?>

                                <form method="POST"
                                    class="delete-form"
                                    onsubmit="return confirm('Are you sure you want to delete this user?');">

                                    <input type="hidden" name="user_id"
                                        value="<?php echo htmlspecialchars($user["user_id"]); ?>">

                                    <button type="submit" name="delete_user" class="delete">
                                        Delete
                                    </button>

                                </form>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="5">No Users Found</td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

</div>

</body>
</html>
