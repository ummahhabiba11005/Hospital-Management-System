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

require_once __DIR__ . "/config/database.php";

$message = "";
$error = "";

$hospitalName = "";
$address = "";
$phone = "";
$email = "";

try {

    // Create settings table if it does not exist
    $conn->exec("
        CREATE TABLE IF NOT EXISTS hospital_settings (
            setting_id INT PRIMARY KEY,
            hospital_name VARCHAR(150) NOT NULL,
            address TEXT,
            phone VARCHAR(30),
            email VARCHAR(150),
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP
        )
    ");

    // Save settings
    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save"])) {

        $hospitalName = trim($_POST["hospital_name"] ?? "");
        $address = trim($_POST["address"] ?? "");
        $phone = trim($_POST["phone"] ?? "");
        $email = trim($_POST["email"] ?? "");

        if ($hospitalName === "") {

            $error = "Please enter hospital name.";

        } elseif ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $error = "Please enter a valid email address.";

        } else {

            $stmt = $conn->prepare("
                INSERT INTO hospital_settings
                    (setting_id, hospital_name, address, phone, email)
                VALUES (1, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    hospital_name = VALUES(hospital_name),
                    address = VALUES(address),
                    phone = VALUES(phone),
                    email = VALUES(email)
            ");

            $stmt->execute([
                $hospitalName,
                $address,
                $phone,
                $email
            ]);

            // Save activity
            try {
                $logStmt = $conn->prepare("
                    INSERT INTO activity_logs (user_id, action)
                    VALUES (?, ?)
                ");

                $logStmt->execute([
                    $_SESSION["user_id"],
                    "Hospital settings updated"
                ]);

            } catch (PDOException $logError) {
                // Continue if activity logging fails
            }

            $message = "Hospital settings saved successfully!";
        }
    }

    // Get saved settings
    $stmt = $conn->query("
        SELECT hospital_name, address, phone, email
        FROM hospital_settings
        WHERE setting_id = 1
        LIMIT 1
    ");

    $settings = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($settings) {
        $hospitalName = $settings["hospital_name"] ?? "";
        $address = $settings["address"] ?? "";
        $phone = $settings["phone"] ?? "";
        $email = $settings["email"] ?? "";
    }

} catch (PDOException $e) {

    $error = "Database Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Hospital Settings</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #263445;
        }

        .header {
            background: #176b87;
            color: white;
            padding: 20px;
        }

        .container {
            max-width: 700px;
            margin: 30px auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 10px #ddd;
        }

        h2 {
            color: #176b87;
        }

        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        input, textarea {
            width: 100%;
            padding: 10px;
            margin-top: 7px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        textarea {
            min-height: 90px;
            resize: vertical;
        }

        button, .back {
            display: inline-block;
            background: #176b87;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 5px;
            margin-top: 20px;
            text-decoration: none;
            cursor: pointer;
        }

        button:hover, .back:hover {
            background: #12566d;
        }

        .success {
            background: #e7f7ed;
            color: #198754;
            padding: 12px;
            border-radius: 5px;
            margin-top: 15px;
        }

        .error {
            background: #fdeaea;
            color: #c0392b;
            padding: 12px;
            border-radius: 5px;
            margin-top: 15px;
        }

    </style>
<link rel="stylesheet" href="css/style.css">
</head>

<body>

<div class="header">
    <h2>Hospital Management System - Settings</h2>
</div>

<div class="container">

    <h2>Hospital Settings</h2>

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

        <label>Hospital Name</label>

        <input
            type="text"
            name="hospital_name"
            placeholder="Enter Hospital Name"
            value="<?php echo htmlspecialchars($hospitalName); ?>"
            required
        >

        <label>Hospital Address</label>

        <textarea
            name="address"
            placeholder="Enter Hospital Address"
        ><?php echo htmlspecialchars($address); ?></textarea>

        <label>Contact Number</label>

        <input
            type="text"
            name="phone"
            placeholder="Enter Contact Number"
            value="<?php echo htmlspecialchars($phone); ?>"
        >

        <label>Email Address</label>

        <input
            type="email"
            name="email"
            placeholder="Enter Email Address"
            value="<?php echo htmlspecialchars($email); ?>"
        >

        <button type="submit" name="save">
            Save Settings
        </button>

    </form>

    <a href="admin/dashboard.php" class="back">
        Back to Dashboard
    </a>

</div>

</body>
</html>
