<?php
session_start();

require_once __DIR__ . "/../config/database.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

// Receptionist access only
$role = strtolower(trim($_SESSION["role"] ?? ""));

if ($role !== "receptionist") {
    die("Access Denied: Receptionist only.");
}

try {
    $patients = $conn->query(
        "SELECT COUNT(*) FROM patients"
    )->fetchColumn();

    $appointments = $conn->query(
        "SELECT COUNT(*) FROM appointments"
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

<title>Receptionist Dashboard</title>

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
    position: fixed;
    background: #123b55;
    color: white;
    padding: 25px 15px;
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

.header {
    background: white;
    padding: 22px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.header h1 {
    color: #123b55;
    margin-bottom: 8px;
}

.header p {
    color: #667788;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    border-left: 5px solid #246080;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.card h3 {
    color: #667788;
    margin-bottom: 15px;
    font-size: 15px;
}

.card h1 {
    color: #123b55;
    font-size: 32px;
}

.section {
    background: white;
    padding: 25px;
    margin-top: 25px;
    border-radius: 10px;
}

.section h2 {
    color: #123b55;
    margin-bottom: 15px;
}

.section p {
    color: #667788;
    line-height: 1.8;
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
<link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="sidebar">

    <h2>Receptionist Panel</h2>

    <a href="dashboard.php" class="active">Dashboard</a>
    <a href="patients.php">Patients</a>
    <a href="appointments.php">Appointments</a>
    <a href="../logout.php">Logout</a>

</div>

<div class="main">

    <div class="header">
        <h1>Receptionist Dashboard</h1>

        <p>
            Welcome,
            <?php echo htmlspecialchars($_SESSION["name"] ?? "Receptionist"); ?>!
        </p>
    </div>

    <div class="cards">

        <div class="card">
            <h3>Total Patients</h3>
            <h1><?php echo htmlspecialchars((string)$patients); ?></h1>
        </div>

        <div class="card">
            <h3>Total Appointments</h3>
            <h1><?php echo htmlspecialchars((string)$appointments); ?></h1>
        </div>

    </div>

    <div class="section">
        <h2>Receptionist Responsibilities</h2>

        <p>
            Receptionist can register new patients, update patient
            information, book appointments and manage appointment records.
        </p>
    </div>

</div>

</body>
</html>
