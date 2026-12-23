<?php
session_start();

require_once __DIR__ . "/config/database.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {
        $error = "Please enter username and password.";
    } else {

        $sql = "SELECT users.*, roles.role_name
                FROM users
                LEFT JOIN roles ON users.role_id = roles.role_id
                WHERE users.username = :username
                LIMIT 1";

        $stmt = $conn->prepare($sql);
        $stmt->execute(["username" => $username]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user["password"])) {

            $role = strtolower(trim($user["role_name"] ?? ""));

            // Set dashboard according to role
            if (in_array($role, ["admin", "administrator"])) {
                $dashboard = "admin/dashboard.php";

            } elseif ($role === "receptionist") {
                $dashboard = "receptionist/dashboard.php";

            } elseif ($role === "doctor") {
                $dashboard = "doctor/dashboard.php";

            } elseif (in_array($role, ["billing staff", "billing_staff", "billing"])) {
                $dashboard = "billing/dashboard.php";

            } else {
                $dashboard = "";
            }

            if ($dashboard !== "") {

                session_regenerate_id(true);

                $_SESSION["user_id"] = $user["user_id"];
                $_SESSION["name"] = $user["name"];
                $_SESSION["role"] = $role;

                // Save login activity
                try {
                    $logStmt = $conn->prepare(
                        "INSERT INTO activity_logs (user_id, action)
                         VALUES (?, ?)"
                    );

                    $logStmt->execute([
                        $user["user_id"],
                        "User logged in"
                    ]);

                } catch (PDOException $e) {
                    // Continue login if activity logging fails
                }

                header("Location: " . $dashboard);
                exit;

            } else {
                $error = "Your account role is not valid.";
            }

        } else {
            $error = "Invalid username or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Hospital Management System - Login</title>

    <style>

        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            background: #eef2f7;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .login-box {
            width: 360px;
            max-width: 95%;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 15px #00000015;
        }

        h2 {
            text-align: center;
            color: #123b65;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            margin-bottom: 18px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button {
            width: 100%;
            padding: 12px;
            background: #123b65;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }

        button:hover {
            background: #2563a6;
        }

        .error {
            color: #b91c1c;
            background: #fee2e2;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
        }

    </style>
<link rel="stylesheet" href="css/style.css">
</head>

<body>

<div class="login-box">

    <h2>Hospital Login</h2>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label>Username</label>
        <input type="text" name="username" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <button type="submit">Login</button>

    </form>

</div>

</body>
</html>
