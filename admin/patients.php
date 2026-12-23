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

// Search
$search = trim($_GET["search"] ?? "");

// Get patients
$sql = "SELECT patient_id, name, gender, age, phone, address
        FROM patients";

if ($search !== "") {
    $sql .= " WHERE name LIKE ?
              OR phone LIKE ?
              OR gender LIKE ?";
}

$sql .= " ORDER BY patient_id DESC";

$stmt = $conn->prepare($sql);

if ($search !== "") {
    $term = "%" . $search . "%";
    $stmt->execute([$term, $term, $term]);
} else {
    $stmt->execute();
}

$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total patients
$totalPatients = $conn->query(
    "SELECT COUNT(*) FROM patients"
)->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin - Patients Management</title>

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

        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        input {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button, .reset-btn {
            background: #246080;
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .reset-btn {
            background: #64748b;
        }

        table {
            width: 100%;
            min-width: 700px;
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

        .empty {
            text-align: center;
            padding: 20px;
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
<link rel="stylesheet" href="../css/style.css"
</head>

<body>

<div class="sidebar">

    <h2>Admin Panel</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="users.php">Users Management</a>
    <a href="doctors.php">Doctors</a>
    <a href="departments.php">Departments</a>
    <a href="patients.php" class="active">Patients</a>
    <a href="appointments.php">Appointments</a>
    <a href="../roles.php">Roles</a>
    <a href="reports.php">Reports</a>
    <a href="../activity_logs.php">Activity Logs</a>
    <a href="../settings.php">Settings</a>
    <a href="../logout.php">Logout</a>


</div>

<div class="main">

    <h2>Patients Management</h2>

    <p>View and manage registered hospital patients.</p>

    <div class="box">

        <h3>Total Patients: <?php echo $totalPatients; ?></h3>

    </div>

    <div class="box">

        <h3>All Patients</h3>

        <form method="GET" class="search-form">

            <input
                type="text"
                name="search"
                placeholder="Search by patient name, phone or gender..."
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <button type="submit">Search</button>

            <a href="patients.php" class="reset-btn">Reset</a>

        </form>

        <table>

            <tr>
                <th>Patient ID</th>
                <th>Name</th>
                <th>Gender</th>
                <th>Age</th>
                <th>Phone</th>
                <th>Address</th>
            </tr>

            <?php if (count($patients) > 0): ?>

                <?php foreach ($patients as $patient): ?>

                    <tr>

                        <td>
                            <?php echo (int)$patient["patient_id"]; ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($patient["name"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($patient["gender"] ?? ""); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars((string)($patient["age"] ?? "")); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($patient["phone"] ?? ""); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($patient["address"] ?? ""); ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6" class="empty">
                        No patients found.
                    </td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

</div>

</body>
</html>
