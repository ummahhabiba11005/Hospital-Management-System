<?php
session_start();

require_once __DIR__ . "/config/database.php";

// Only Admin can register new users
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userRole = strtolower(trim($_SESSION["role"] ?? ""));

if (!in_array($userRole, ["admin", "administrator"], true)) {
    die("Access Denied: Only Admin can register new users.");
}

$message = "";
$error = "";

$name = "";
$username = "";
$role_id = "";

try {

    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        $name = trim($_POST["name"] ?? "");
        $username = trim($_POST["username"] ?? "");
        $password = $_POST["password"] ?? "";
        $role_id = $_POST["role_id"] ?? "";

        if ($name === "" || $username === "" || $password === "" || $role_id === "") {

            $error = "Please fill in all fields.";

        } elseif (strlen($password) < 8) {

            $error = "Password must be at least 8 characters.";

        } else {

            // Check selected role
            $roleCheck = $conn->prepare(
                "SELECT role_id, role_name FROM roles WHERE role_id = ?"
            );

            $roleCheck->execute([$role_id]);
            $selectedRole = $roleCheck->fetch(PDO::FETCH_ASSOC);

            if (!$selectedRole) {

                $error = "Please select a valid role.";

            } else {

                // Check duplicate username
                $check = $conn->prepare(
                    "SELECT user_id FROM users WHERE username = ?"
                );

                $check->execute([$username]);

                if ($check->fetch()) {

                    $error = "Username already exists!";

                } else {

                    // Secure password
                    $hashedPassword = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // Create user
                    $sql = "INSERT INTO users
                            (name, username, password, role_id)
                            VALUES (?, ?, ?, ?)";

                    $stmt = $conn->prepare($sql);

                    $stmt->execute([
                        $name,
                        $username,
                        $hashedPassword,
                        $role_id
                    ]);

                    // Save registration activity
                    try {

                        $newUserId = (int)$conn->lastInsertId();

                        $logStmt = $conn->prepare(
                            "INSERT INTO activity_logs (user_id, action)
                             VALUES (?, ?)"
                        );

                        $logStmt->execute([
                            $_SESSION["user_id"],
                            "Admin registered a new user: " . $username
                        ]);

                    } catch (PDOException $logError) {
                        // Registration remains successful if logging fails
                    }

                    $message = "User registered successfully!";

                    $name = "";
                    $username = "";
                    $role_id = "";
                }
            }
        }
    }

    // Get available roles
    $roles = $conn->query(
        "SELECT role_id, role_name FROM roles ORDER BY role_id ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    $error = "Database Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Register User - Hospital Management</title>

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
    padding: 22px;
    border-radius: 10px;
    margin-bottom: 30px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.topbar h1 {
    color: #123b55;
    font-size: 25px;
}

.topbar p {
    color: #667788;
    margin-top: 8px;
}

.register-box {
    background: white;
    max-width: 600px;
    margin: auto;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.register-box h2 {
    color: #123b55;
    margin-bottom: 25px;
    text-align: center;
}

.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    color: #34495e;
    font-size: 14px;
}

input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccd5df;
    border-radius: 6px;
    font-size: 14px;
    outline: none;
}

input:focus, select:focus {
    border-color: #246080;
}

button {
    width: 100%;
    padding: 13px;
    background: #123b55;
    color: white;
    border: none;
    border-radius: 6px;
    font-size: 15px;
    cursor: pointer;
}

button:hover {
    background: #246080;
}

.success {
    background: #e7f7ed;
    color: #198754;
    padding: 12px;
    border-radius: 5px;
    margin-bottom: 18px;
    text-align: center;
}

.error {
    background: #fdeaea;
    color: #c0392b;
    padding: 12px;
    border-radius: 5px;
    margin-bottom: 18px;
    text-align: center;
}

.login-link {
    display: block;
    text-align: center;
    margin-top: 20px;
    color: #246080;
    text-decoration: none;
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
    <a href="medical_records.php">Medical Records</a>
    <a href="treatments.php">Treatments</a>
    <a href="billing.php">Billing</a>
    <a href="bills.php">Bills</a>
    <a href="payments.php">Payments</a>
    <a href="users.php">Users</a>
    <a href="roles.php">Roles</a>
    <a href="activity_logs.php">Activity Logs</a>
    <a href="reports.php">Reports</a>
    <a href="register.php" class="active">Register User</a>
    <a href="logout.php">Logout</a>

</div>

<div class="main">

    <div class="topbar">
        <h1>User Registration</h1>
        <p>Create a new hospital system account</p>
    </div>

    <div class="register-box">

        <h2>Create New Account</h2>

        <?php if ($message !== ""): ?>
            <div class="success">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Full Name</label>
                <input
                    type="text"
                    name="name"
                    placeholder="Enter Full Name"
                    value="<?php echo htmlspecialchars($name); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Username</label>
                <input
                    type="text"
                    name="username"
                    placeholder="Enter Username"
                    value="<?php echo htmlspecialchars($username); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Password</label>
                <input
                    type="password"
                    name="password"
                    placeholder="Minimum 8 characters"
                    minlength="8"
                    required
                >
            </div>

            <div class="form-group">
                <label>Select Role</label>

                <select name="role_id" required>

                    <option value="">Select Role</option>

                    <?php foreach ($roles as $role): ?>

                        <option
                            value="<?php echo htmlspecialchars((string)$role["role_id"]); ?>"
                            <?php echo ((string)$role_id === (string)$role["role_id"]) ? "selected" : ""; ?>
                        >
                            <?php echo htmlspecialchars($role["role_name"]); ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <button type="submit">Register User</button>

        </form>

        <a href="admin/dashboard.php" class="login-link">
            Back to Dashboard
        </a>

    </div>

</div>

</body>
</html>
