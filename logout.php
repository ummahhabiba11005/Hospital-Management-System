<?php

session_start();

require_once __DIR__ . "/config/database.php";

// Save logout activity before destroying session
if (isset($_SESSION["user_id"])) {

    try {
        $userId = (int)$_SESSION["user_id"];

        $stmt = $conn->prepare(
            "INSERT INTO activity_logs (user_id, action)
             VALUES (?, ?)"
        );

        $stmt->execute([
            $userId,
            "User logged out"
        ]);

    } catch (PDOException $e) {
        // Continue logout even if activity logging fails
    }
}

// Remove all session variables
session_unset();

// Destroy user session
session_destroy();

// Redirect to login page
header("Location: login.php");
exit;

?>
