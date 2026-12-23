<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$currentRole = strtolower(trim($_SESSION["role"] ?? ""));

if (!in_array($currentRole, ["admin", "administrator"], true)) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/actions/activity_log.php";

$message = "";
$editRole = null;
$currentUserId = (int)$_SESSION["user_id"];

// Core roles cannot be renamed or deleted
$coreRoles = ["admin", "administrator", "receptionist", "doctor",
              "billing staff", "billing_staff", "billing"];

// Add Role
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_role"])) {

    $roleName = trim($_POST["role_name"] ?? "");

    if ($roleName === "") {
        $message = "Please enter a role name.";
    } elseif (strlen($roleName) > 50) {
        $message = "Role name cannot exceed 50 characters.";
    } else {
        $check = $conn->prepare(
            "SELECT role_id FROM roles WHERE LOWER(role_name) = LOWER(?)"
        );
        $check->execute([$roleName]);

        if ($check->fetch()) {
            $message = "This role already exists.";
        } else {
            try {
                $stmt = $conn->prepare(
                    "INSERT INTO roles (role_name) VALUES (?)"
                );
                $stmt->execute([$roleName]);

                logActivity($conn, $currentUserId, "Admin added role: " . $roleName);

                $message = "Role added successfully!";
            } catch (PDOException $e) {
                $message = "Unable to add role.";
            }
        }
    }
}

// Update Role
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_role"])) {

    $roleId = (int)($_POST["role_id"] ?? 0);
    $roleName = trim($_POST["role_name"] ?? "");

    if ($roleId <= 0 || $roleName === "") {
        $message = "Please enter a valid role name.";
    } elseif (strlen($roleName) > 50) {
        $message = "Role name cannot exceed 50 characters.";
    } else {
        $oldStmt = $conn->prepare(
            "SELECT role_name FROM roles WHERE role_id = ?"
        );
        $oldStmt->execute([$roleId]);
        $oldName = $oldStmt->fetchColumn();

        if (!$oldName) {
            $message = "Role not found.";
        } elseif (in_array(strtolower(trim($oldName)), $coreRoles, true)) {
            $message = "Important system roles cannot be renamed.";
        } else {
            $check = $conn->prepare(
                "SELECT role_id FROM roles
                 WHERE LOWER(role_name) = LOWER(?) AND role_id != ?"
            );
            $check->execute([$roleName, $roleId]);

            if ($check->fetch()) {
                $message = "This role name already exists.";
            } else {
                try {
                    $stmt = $conn->prepare(
                        "UPDATE roles SET role_name = ? WHERE role_id = ?"
                    );
                    $stmt->execute([$roleName, $roleId]);

                    logActivity(
                        $conn,
                        $currentUserId,
                        "Admin updated role: " . $oldName . " to " . $roleName
                    );

                    $message = "Role updated successfully!";
                } catch (PDOException $e) {
                    $message = "Unable to update role.";
                }
            }
        }
    }
}

// Delete Role
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_role"])) {

    $roleId = (int)($_POST["role_id"] ?? 0);

    if ($roleId <= 0) {
        $message = "Invalid role.";
    } else {
        $getRole = $conn->prepare(
            "SELECT role_name FROM roles WHERE role_id = ?"
        );
        $getRole->execute([$roleId]);
        $roleName = $getRole->fetchColumn();

        if (!$roleName) {
            $message = "Role not found.";
        } elseif (in_array(strtolower(trim($roleName)), $coreRoles, true)) {
            $message = "Important system roles cannot be deleted.";
        } else {
            $check = $conn->prepare(
                "SELECT COUNT(*) FROM users WHERE role_id = ?"
            );
            $check->execute([$roleId]);

            $assignedUsers = (int)$check->fetchColumn();

            if ($assignedUsers > 0) {
                $message = "This role is assigned to users and cannot be deleted.";
            } else {
                try {
                    $stmt = $conn->prepare(
                        "DELETE FROM roles WHERE role_id = ?"
                    );
                    $stmt->execute([$roleId]);

                    logActivity(
                        $conn,
                        $currentUserId,
                        "Admin deleted role: " . $roleName
                    );

                    $message = "Role deleted successfully!";
                } catch (PDOException $e) {
                    $message = "Unable to delete this role.";
                }
            }
        }
    }
}

// Edit Role
if (isset($_GET["edit"])) {

    $editId = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM roles WHERE role_id = ?"
    );
    $stmt->execute([$editId]);

    $editRole = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($editRole && in_array(
        strtolower(trim($editRole["role_name"])),
        $coreRoles,
        true
    )) {
        $message = "Important system roles cannot be edited.";
        $editRole = null;
    }
}

// Search Roles
$search = trim($_GET["search"] ?? "");

$sql = "SELECT * FROM roles";

if ($search !== "") {
    $sql .= " WHERE role_name LIKE ?";
    $stmt = $conn->prepare($sql . " ORDER BY role_id DESC");
    $stmt->execute(["%" . $search . "%"]);
} else {
    $stmt = $conn->query($sql . " ORDER BY role_id DESC");
}

$roles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total Roles
$totalRoles = $conn->query(
    "SELECT COUNT(*) FROM roles"
)->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roles Management</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        .container {
            background: white;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .container h3 {
            color: #123b55;
            margin-bottom: 18px;
        }

        .message {
            padding: 12px;
            margin-bottom: 18px;
            background: #e0f5e9;
            color: #167344;
            border-radius: 6px;
        }

        .edit {
            background: #ffc107;
            color: black;
            padding: 8px 12px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
        }

        .delete {
            background: #dc3545;
            color: white;
        }

        .search-box {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .search-box input {
            flex: 1;
            min-width: 180px;
        }

        .delete-form {
            display: inline;
        }

        .table-wrapper {
            overflow-x: auto;
        }
    </style>
</head>

<body>

<div class="sidebar">
    <h2>Hospital System</h2>

    <a href="admin/dashboard.php">Dashboard</a>
    <a href="admin/users.php">Users</a>
    <a href="doctors.php">Doctors</a>
    <a href="departments.php">Departments</a>
    <a href="patients.php">Patients</a>
    <a href="appointments.php">Appointments</a>
    <a href="roles.php" class="active">Roles</a>
    <a href="reports.php">Reports</a>
    <a href="activity_logs.php">Activity Logs</a>
    <a href="settings.php">Settings</a>
    <a href="logout.php">Logout</a>
</div>

<div class="main">

    <div class="topbar">
        <h1>Roles Management</h1>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="stats">
        <div class="stat-card">
            <h3>Total Roles</h3>
            <h2><?php echo (int)$totalRoles; ?></h2>
        </div>
    </div>

    <div class="container">

        <h3>
            <?php echo $editRole ? "Edit Role" : "Add New Role"; ?>
        </h3>

        <form method="POST">

            <?php if ($editRole): ?>
                <input type="hidden" name="role_id"
                       value="<?php echo (int)$editRole["role_id"]; ?>">
            <?php endif; ?>

            <label>Role Name</label>

            <input type="text"
                   name="role_name"
                   placeholder="Enter role name"
                   maxlength="50"
                   value="<?php echo htmlspecialchars($editRole["role_name"] ?? ""); ?>"
                   required>

            <?php if ($editRole): ?>

                <button type="submit" name="update_role">Update Role</button>
                <a href="roles.php" class="btn">Cancel</a>

            <?php else: ?>

                <button type="submit" name="add_role">Add Role</button>

            <?php endif; ?>

        </form>
    </div>

    <div class="container">

        <h3>All Roles</h3>

        <form method="GET" class="search-box">
            <input type="text"
                   name="search"
                   placeholder="Search role name..."
                   value="<?php echo htmlspecialchars($search); ?>">

            <button type="submit">Search</button>
            <a href="roles.php" class="btn">Reset</a>
        </form>

        <div class="table-wrapper">
            <table>
                <tr>
                    <th>Role ID</th>
                    <th>Role Name</th>
                    <th>Actions</th>
                </tr>

                <?php if (count($roles) > 0): ?>

                    <?php foreach ($roles as $role): ?>
                        <tr>
                            <td><?php echo (int)$role["role_id"]; ?></td>

                            <td>
                                <?php echo htmlspecialchars($role["role_name"]); ?>
                            </td>

                            <td>
                                <?php
                                $isCoreRole = in_array(
                                    strtolower(trim($role["role_name"])),
                                    $coreRoles,
                                    true
                                );
                                ?>

                                <?php if (!$isCoreRole): ?>
                                    <a class="edit"
                                       href="roles.php?edit=<?php echo (int)$role["role_id"]; ?>">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          class="delete-form"
                                          onsubmit="return confirm('Are you sure you want to delete this role?');">

                                        <input type="hidden"
                                               name="role_id"
                                               value="<?php echo (int)$role["role_id"]; ?>">

                                        <button type="submit"
                                                name="delete_role"
                                                class="delete">
                                            Delete
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span>Protected System Role</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="3">No roles found.</td>
                    </tr>

                <?php endif; ?>
            </table>
        </div>

    </div>

</div>

</body>
</html>
