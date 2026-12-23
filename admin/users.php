<?php
session_start();

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../actions/activity_log.php";

// Admin login check
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

$role = strtolower(trim($_SESSION["role"] ?? ""));

if (!in_array($role, ["admin", "administrator"], true)) {
    header("Location: ../login.php");
    exit;
}

$message = "";
$currentUserId = (int)$_SESSION["user_id"];

// Add User
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_user"])) {

    $name = trim($_POST["name"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $role_id = (int)($_POST["role_id"] ?? 0);

    if ($name === "" || $username === "" || $password === "" || $role_id <= 0) {
        $message = "Please fill in all fields.";
    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters.";
    } else {
        $check = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
        $check->execute([$username]);

        $roleCheck = $conn->prepare("SELECT role_id FROM roles WHERE role_id = ?");
        $roleCheck->execute([$role_id]);

        if ($check->fetch()) {
            $message = "Username already exists.";
        } elseif (!$roleCheck->fetch()) {
            $message = "Invalid role selected.";
        } else {
            try {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $conn->prepare(
                    "INSERT INTO users (name, username, password, role_id)
                     VALUES (?, ?, ?, ?)"
                );

                $stmt->execute([$name, $username, $hashedPassword, $role_id]);

                logActivity($conn, $currentUserId, "Admin created user: " . $username);

                $message = "User created successfully!";
            } catch (PDOException $e) {
                $message = "Unable to create user.";
            }
        }
    }
}

// Update User
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_user"])) {

    $userId = (int)($_POST["user_id"] ?? 0);
    $name = trim($_POST["name"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $newPassword = $_POST["password"] ?? "";
    $roleId = (int)($_POST["role_id"] ?? 0);

    if ($userId <= 0 || $name === "" || $username === "" || $roleId <= 0) {
        $message = "Please fill in all required fields.";
    } elseif ($newPassword !== "" && strlen($newPassword) < 8) {
        $message = "Password must be at least 8 characters.";
    } else {
        $check = $conn->prepare(
            "SELECT user_id FROM users WHERE username = ? AND user_id != ?"
        );
        $check->execute([$username, $userId]);

        $roleCheck = $conn->prepare(
            "SELECT role_id FROM roles WHERE role_id = ?"
        );
        $roleCheck->execute([$roleId]);

        if ($check->fetch()) {
            $message = "Username already exists.";
        } elseif (!$roleCheck->fetch()) {
            $message = "Invalid role selected.";
        } else {
            try {
                if ($userId === $currentUserId) {
                    $oldRole = $conn->prepare(
                        "SELECT r.role_name
                         FROM users u
                         JOIN roles r ON u.role_id = r.role_id
                         WHERE u.user_id = ?"
                    );
                    $oldRole->execute([$userId]);
                    $currentRole = strtolower(trim($oldRole->fetchColumn() ?: ""));

                    if (!in_array($currentRole, ["admin", "administrator"], true)) {
                        $message = "Your account does not have an admin role.";
                    } else {
                        $roleId = (int)$conn->query(
                            "SELECT role_id FROM roles
                             WHERE LOWER(role_name) IN ('admin', 'administrator')
                             ORDER BY role_id LIMIT 1"
                        )->fetchColumn();
                    }
                }

                if ($message === "") {
                    if ($newPassword !== "") {
                        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

                        $stmt = $conn->prepare(
                            "UPDATE users
                             SET name = ?, username = ?, password = ?, role_id = ?
                             WHERE user_id = ?"
                        );
                        $stmt->execute([$name, $username, $hashedPassword, $roleId, $userId]);
                    } else {
                        $stmt = $conn->prepare(
                            "UPDATE users
                             SET name = ?, username = ?, role_id = ?
                             WHERE user_id = ?"
                        );
                        $stmt->execute([$name, $username, $roleId, $userId]);
                    }

                    logActivity($conn, $currentUserId, "Admin updated user: " . $username);
                    $message = "User updated successfully!";
                }
            } catch (PDOException $e) {
                $message = "Unable to update user.";
            }
        }
    }
}

// Delete User
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_user"])) {

    $userId = (int)($_POST["user_id"] ?? 0);

    if ($userId <= 0) {
        $message = "Invalid user.";
    } elseif ($userId === $currentUserId) {
        $message = "You cannot delete your own account.";
    } else {
        try {
            $getUser = $conn->prepare("SELECT username FROM users WHERE user_id = ?");
            $getUser->execute([$userId]);
            $deletedUsername = $getUser->fetchColumn();

            if ($deletedUsername) {
                $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
                $stmt->execute([$userId]);

                logActivity(
                    $conn,
                    $currentUserId,
                    "Admin deleted user: " . $deletedUsername
                );

                $message = "User deleted successfully!";
            } else {
                $message = "User not found.";
            }
        } catch (PDOException $e) {
            $message = "User cannot be deleted because related records exist.";
        }
    }
}

// Edit User Data
$editUser = null;

if (isset($_GET["edit"])) {
    $editId = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT user_id, name, username, role_id
         FROM users WHERE user_id = ?"
    );
    $stmt->execute([$editId]);
    $editUser = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get Roles
$roles = $conn->query(
    "SELECT role_id, role_name FROM roles ORDER BY role_name"
)->fetchAll(PDO::FETCH_ASSOC);

// Search Users
$search = trim($_GET["search"] ?? "");

$sql = "SELECT u.user_id, u.name, u.username, u.role_id, r.role_name
        FROM users u
        LEFT JOIN roles r ON u.role_id = r.role_id";

if ($search !== "") {
    $sql .= " WHERE u.name LIKE ? OR u.username LIKE ? OR r.role_name LIKE ?";
    $stmt = $conn->prepare($sql . " ORDER BY u.user_id DESC");
    $term = "%$search%";
    $stmt->execute([$term, $term, $term]);
} else {
    $stmt = $conn->query($sql . " ORDER BY u.user_id DESC");
}

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalUsers = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - Users Management</title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="sidebar">
    <h2>Admin Panel</h2>
    <a href="dashboard.php">Dashboard</a>
    <a href="users.php" class="active">Users Management</a>
    <a href="../doctors.php">Doctors</a>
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

    <div class="topbar">
        <h1>Users Management</h1>
        <p>Manage hospital user accounts and roles.</p>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <h3>Total Users: <?php echo (int)$totalUsers; ?></h3>
    </div>

    <div class="card">
        <h2 class="section-title">
            <?php echo $editUser ? "Edit User" : "Create New User"; ?>
        </h2>

        <form method="POST">

            <?php if ($editUser): ?>
                <input type="hidden" name="user_id"
                       value="<?php echo (int)$editUser["user_id"]; ?>">
            <?php endif; ?>

            <label>Full Name</label>
            <input type="text" name="name" maxlength="100"
                   value="<?php echo htmlspecialchars($editUser["name"] ?? ""); ?>"
                   required>

            <label>Username</label>
            <input type="text" name="username" maxlength="50"
                   value="<?php echo htmlspecialchars($editUser["username"] ?? ""); ?>"
                   required>

            <label>Password <?php echo $editUser ? "(Leave blank to keep current password)" : ""; ?></label>
            <input type="password" name="password" minlength="8"
                   <?php echo $editUser ? "" : "required"; ?>>

            <label>Select Role</label>
            <select name="role_id" required>
                <option value="">Select Role</option>
                <?php foreach ($roles as $item): ?>
                    <option value="<?php echo (int)$item["role_id"]; ?>"
                        <?php echo (($editUser["role_id"] ?? "") == $item["role_id"]) ? "selected" : ""; ?>>
                        <?php echo htmlspecialchars($item["role_name"]); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <?php if ($editUser): ?>
                <button type="submit" name="update_user">Update User</button>
                <a href="users.php" class="btn">Cancel</a>
            <?php else: ?>
                <button type="submit" name="add_user">Create User</button>
            <?php endif; ?>
        </form>
    </div>

    <div class="card">
        <h2 class="section-title">Search Users</h2>
        <form method="GET">
            <input type="text" name="search"
                   placeholder="Search name, username or role"
                   value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit">Search</button>
            <a href="users.php" class="btn">Show All</a>
        </form>
    </div>

    <div class="card">
        <h2 class="section-title">All Users</h2>

        <div style="overflow-x:auto;">
            <table>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Actions</th>
                </tr>

                <?php if (count($users) > 0): ?>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo (int)$user["user_id"]; ?></td>
                            <td><?php echo htmlspecialchars($user["name"]); ?></td>
                            <td><?php echo htmlspecialchars($user["username"]); ?></td>
                            <td><?php echo htmlspecialchars($user["role_name"] ?? "No Role"); ?></td>
                            <td>
                                <a class="btn"
                                   href="users.php?edit=<?php echo (int)$user["user_id"]; ?>">
                                    Edit
                                </a>

                                <?php if ((int)$user["user_id"] !== $currentUserId): ?>
                                    <form method="POST" style="display:inline;"
                                          onsubmit="return confirm('Delete this user?');">
                                        <input type="hidden" name="user_id"
                                               value="<?php echo (int)$user["user_id"]; ?>">
                                        <button type="submit" name="delete_user"
                                                style="background:#c0392b;">
                                            Delete
                                        </button>
                                    </form>
                                <?php else: ?>
                                    Current Account
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5">No users found.</td></tr>
                <?php endif; ?>
            </table>
        </div>
    </div>

</div>
</body>
</html>
