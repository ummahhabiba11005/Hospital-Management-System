<?php
session_start();

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Check Admin role
$role = strtolower(trim($_SESSION["role"] ?? ""));

if (!in_array($role, ["admin", "administrator"], true)) {
    header("Location: login.php");
    exit;
}

// Database connection
require_once __DIR__ . "/config/database.php";

$search = trim($_GET["search"] ?? "");

try {

    // Get activity logs with usernames
    $sql = "
        SELECT
            activity_logs.log_id,
            activity_logs.user_id,
            users.name AS user_name,
            activity_logs.action,
            activity_logs.created_at
        FROM activity_logs
        LEFT JOIN users
            ON activity_logs.user_id = users.user_id
    ";

    if ($search !== "") {
        $sql .= "
            WHERE users.name LIKE :search
            OR activity_logs.action LIKE :search
            OR CAST(activity_logs.user_id AS CHAR) LIKE :search
        ";
    }

    $sql .= " ORDER BY activity_logs.log_id DESC";

    $stmt = $conn->prepare($sql);

    if ($search !== "") {
        $stmt->execute(["search" => "%$search%"]);
    } else {
        $stmt->execute();
    }

    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalLogs = $conn->query(
        "SELECT COUNT(*) FROM activity_logs"
    )->fetchColumn();

} catch (PDOException $e) {
    die("Database Error: " . htmlspecialchars($e->getMessage()));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Activity Logs - Hospital Management</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f7fb;
    color: #263445;
}

.sidebar {
    width: 250px;
    height: 100vh;
    background: #123b55;
    color: white;
    position: fixed;
    padding: 25px 15px;
    overflow-y: auto;
}

.sidebar h2 {
    text-align: center;
    margin-bottom: 35px;
    font-size: 21px;
}

.sidebar a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 13px 15px;
    margin-bottom: 7px;
    border-radius: 6px;
    font-size: 14px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #246080;
}

.main {
    margin-left: 250px;
    padding: 30px;
}

.topbar {
    background: white;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.topbar h1 {
    color: #123b55;
    font-size: 24px;
}

.topbar p {
    color: #667788;
    margin-top: 8px;
}

.card {
    background: white;
    padding: 22px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    max-width: 260px;
}

.card h3 {
    color: #667788;
    font-size: 14px;
    margin-bottom: 12px;
}

.card p {
    color: #123b55;
    font-size: 28px;
    font-weight: bold;
}

.table-container {
    background: white;
    padding: 22px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    overflow-x: auto;
}

.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.table-header h2 {
    color: #123b55;
    font-size: 19px;
}

.search-box {
    display: flex;
    gap: 8px;
}

.search-box input {
    padding: 10px;
    border: 1px solid #ccd5df;
    border-radius: 5px;
    outline: none;
}

button {
    background: #123b55;
    color: white;
    border: none;
    padding: 10px 16px;
    border-radius: 5px;
    cursor: pointer;
}

button:hover {
    background: #246080;
}

.clear {
    background: #667788;
    text-decoration: none;
    color: white;
    padding: 10px 14px;
    border-radius: 5px;
    font-size: 13px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    padding: 14px;
    border-bottom: 1px solid #e5eaf0;
    text-align: left;
    font-size: 14px;
}

th {
    background: #123b55;
    color: white;
}

tr:hover {
    background: #f5f8fb;
}

.no-data {
    text-align: center;
    padding: 25px;
    color: #777;
}

@media(max-width: 750px) {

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
<link rel="stylesheet" href="css/style.css">
</head>

<body>

<div class="sidebar">

    <h2>Hospital System</h2>

    <a href="admin/dashboard.php">Dashboard</a>
    <a href="admin/patients.php">Patients</a>
    <a href="admin/doctors.php">Doctors</a>
    <a href="admin/departments.php">Departments</a>
    <a href="admin/appointments.php">Appointments</a>
    <a href="users.php">Users</a>
    <a href="roles.php">Roles</a>
    <a href="reports.php">Reports</a>
    <a href="register.php">Register User</a>
    <a href="activity_logs.php" class="active">Activity Logs</a>
    <a href="settings.php">Settings</a>
    <a href="logout.php">Logout</a>

</div>

<div class="main">

    <div class="topbar">
        <h1>Activity Logs Management</h1>
        <p>View system activity records</p>
    </div>

    <div class="card">
        <h3>Total Activity Logs</h3>
        <p><?php echo htmlspecialchars((string)$totalLogs); ?></p>
    </div>

    <div class="table-container">

        <div class="table-header">

            <h2>All Activity Logs</h2>

            <form method="GET" class="search-box">

                <input
                    type="text"
                    name="search"
                    placeholder="Search logs..."
                    value="<?php echo htmlspecialchars($search); ?>"
                >

                <button type="submit">Search</button>

                <a href="activity_logs.php" class="clear">Clear</a>

            </form>

        </div>

        <table>

            <thead>
                <tr>
                    <th>Log ID</th>
                    <th>User ID</th>
                    <th>User Name</th>
                    <th>Action</th>
                    <th>Date & Time</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($logs) > 0): ?>

                    <?php foreach ($logs as $log): ?>

                        <tr>
                            <td><?php echo htmlspecialchars((string)$log["log_id"]); ?></td>

                            <td><?php echo htmlspecialchars((string)($log["user_id"] ?? "")); ?></td>

                            <td><?php echo htmlspecialchars($log["user_name"] ?? "Unknown User"); ?></td>

                            <td><?php echo htmlspecialchars($log["action"] ?? ""); ?></td>

                            <td><?php echo htmlspecialchars($log["created_at"] ?? ""); ?></td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="no-data">
                            No Activity Logs Found
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>
