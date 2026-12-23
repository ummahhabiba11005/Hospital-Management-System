<?php

function logActivity($conn, $userId, $action)
{
    try {
        $stmt = $conn->prepare(
            "INSERT INTO activity_logs (user_id, action)
             VALUES (?, ?)"
        );

        $stmt->execute([
            $userId,
            $action
        ]);

        return true;

    } catch (PDOException $e) {
        return false;
    }
}

?>
