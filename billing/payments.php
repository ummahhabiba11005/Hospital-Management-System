<?php
session_start();

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../actions/activity_log.php";

// Login check
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

// Admin and Billing Staff role check
$role = strtolower(trim($_SESSION["role"] ?? ""));

if (!in_array($role, [
    "admin",
    "administrator",
    "billing staff",
    "billing_staff",
    "billing",
    "billing-staff"
], true)) {
    header("Location: ../login.php");
    exit;
}

$message = "";
$userId = (int)$_SESSION["user_id"];

$allowedMethods = ["Cash", "Card", "Bank Transfer", "Online"];

// Validate payment date
function validPaymentDate($date) {
    $dateObject = DateTime::createFromFormat("!Y-m-d", $date);
    return $dateObject && $dateObject->format("Y-m-d") === $date;
}

// Update bill status according to payments
function updateBillStatus($conn, $billId) {
    $stmt = $conn->prepare(
        "SELECT total_amount FROM bills WHERE bill_id = ?"
    );
    $stmt->execute([$billId]);
    $total = $stmt->fetchColumn();

    if ($total === false) {
        return;
    }

    $stmt = $conn->prepare(
        "SELECT COALESCE(SUM(amount), 0)
         FROM payments WHERE bill_id = ?"
    );
    $stmt->execute([$billId]);
    $paid = (float)$stmt->fetchColumn();

    $status = ($paid >= (float)$total) ? "Paid" : "Unpaid";

    $stmt = $conn->prepare(
        "UPDATE bills SET status = ? WHERE bill_id = ?"
    );
    $stmt->execute([$status, $billId]);
}

// ADD PAYMENT
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_payment"])) {

    $billId = (int)($_POST["bill_id"] ?? 0);
    $amount = $_POST["amount"] ?? "";
    $paymentDate = trim($_POST["payment_date"] ?? "");
    $paymentMethod = $_POST["payment_method"] ?? "";

    if (
        $billId <= 0 ||
        $amount === "" ||
        !is_numeric($amount) ||
        (float)$amount <= 0 ||
        !validPaymentDate($paymentDate) ||
        !in_array($paymentMethod, $allowedMethods, true)
    ) {
        $message = "Please enter valid payment details.";
    } else {
        try {
            $conn->beginTransaction();

            $check = $conn->prepare(
                "SELECT bill_id, total_amount
                 FROM bills
                 WHERE bill_id = ?
                 FOR UPDATE"
            );
            $check->execute([$billId]);
            $bill = $check->fetch(PDO::FETCH_ASSOC);

            if (!$bill) {
                throw new Exception("Selected bill does not exist.");
            }

            $paidQuery = $conn->prepare(
                "SELECT COALESCE(SUM(amount), 0)
                 FROM payments WHERE bill_id = ?"
            );
            $paidQuery->execute([$billId]);

            $alreadyPaid = (float)$paidQuery->fetchColumn();
            $remaining = (float)$bill["total_amount"] - $alreadyPaid;
            $amount = (float)$amount;

            if ($remaining <= 0) {
                throw new Exception("This bill is already fully paid.");
            }

            if ($amount > $remaining + 0.001) {
                throw new Exception("Payment cannot exceed remaining bill amount.");
            }

            $stmt = $conn->prepare(
                "INSERT INTO payments
                 (bill_id, amount, payment_date, payment_method)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->execute([
                $billId,
                $amount,
                $paymentDate,
                $paymentMethod
            ]);

            updateBillStatus($conn, $billId);

            $conn->commit();

            logActivity(
                $conn,
                $userId,
                "Payment added for Bill ID: " . $billId
            );

            $message = "Payment recorded successfully.";

        } catch (Exception $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $message = $e instanceof PDOException
                ? "Unable to record payment."
                : $e->getMessage();
        }
    }
}

// EDIT PAYMENT
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["edit_payment"])) {

    $paymentId = (int)($_POST["payment_id"] ?? 0);
    $amount = $_POST["amount"] ?? "";
    $paymentDate = trim($_POST["payment_date"] ?? "");
    $paymentMethod = $_POST["payment_method"] ?? "";

    if (
        $paymentId <= 0 ||
        $amount === "" ||
        !is_numeric($amount) ||
        (float)$amount <= 0 ||
        !validPaymentDate($paymentDate) ||
        !in_array($paymentMethod, $allowedMethods, true)
    ) {
        $message = "Please enter valid payment details.";
    } else {
        try {
            $conn->beginTransaction();

            $stmt = $conn->prepare(
                "SELECT payment_id, bill_id
                 FROM payments
                 WHERE payment_id = ?
                 FOR UPDATE"
            );
            $stmt->execute([$paymentId]);
            $payment = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$payment) {
                throw new Exception("Payment record not found.");
            }

            $billId = (int)$payment["bill_id"];

            $billCheck = $conn->prepare(
                "SELECT total_amount
                 FROM bills
                 WHERE bill_id = ?
                 FOR UPDATE"
            );
            $billCheck->execute([$billId]);
            $bill = $billCheck->fetch(PDO::FETCH_ASSOC);

            if (!$bill) {
                throw new Exception("Related bill not found.");
            }

            $paidQuery = $conn->prepare(
                "SELECT COALESCE(SUM(amount), 0)
                 FROM payments
                 WHERE bill_id = ? AND payment_id != ?"
            );
            $paidQuery->execute([$billId, $paymentId]);

            $otherPayments = (float)$paidQuery->fetchColumn();
            $newAmount = (float)$amount;
            $remaining = (float)$bill["total_amount"] - $otherPayments;

            if ($newAmount > $remaining + 0.001) {
                throw new Exception("Payment cannot exceed remaining bill amount.");
            }

            $update = $conn->prepare(
                "UPDATE payments
                 SET amount = ?, payment_date = ?, payment_method = ?
                 WHERE payment_id = ?"
            );

            $update->execute([
                $newAmount,
                $paymentDate,
                $paymentMethod,
                $paymentId
            ]);

            updateBillStatus($conn, $billId);

            $conn->commit();

            logActivity(
                $conn,
                $userId,
                "Payment updated. Payment ID: " . $paymentId
            );

            $message = "Payment updated successfully.";

        } catch (Exception $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $message = $e instanceof PDOException
                ? "Unable to update payment."
                : $e->getMessage();
        }
    }
}

// DELETE PAYMENT
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_payment"])) {

    $paymentId = (int)($_POST["payment_id"] ?? 0);

    if ($paymentId <= 0) {
        $message = "Invalid payment record.";
    } else {
        try {
            $conn->beginTransaction();

            $stmt = $conn->prepare(
                "SELECT payment_id, bill_id
                 FROM payments
                 WHERE payment_id = ?
                 FOR UPDATE"
            );
            $stmt->execute([$paymentId]);
            $payment = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$payment) {
                throw new Exception("Payment record not found.");
            }

            $billId = (int)$payment["bill_id"];

            $billLock = $conn->prepare(
                "SELECT bill_id FROM bills
                 WHERE bill_id = ?
                 FOR UPDATE"
            );
            $billLock->execute([$billId]);

            if (!$billLock->fetch()) {
                throw new Exception("Related bill not found.");
            }

            $delete = $conn->prepare(
                "DELETE FROM payments WHERE payment_id = ?"
            );
            $delete->execute([$paymentId]);

            updateBillStatus($conn, $billId);

            $conn->commit();

            logActivity(
                $conn,
                $userId,
                "Payment deleted. Payment ID: " . $paymentId
            );

            $message = "Payment deleted successfully.";

        } catch (Exception $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $message = $e instanceof PDOException
                ? "Unable to delete payment."
                : $e->getMessage();
        }
    }
}

// Get unpaid bills and remaining amounts
$billQuery = $conn->query(
    "SELECT b.bill_id, b.total_amount, b.bill_date,
            p.name AS patient_name,
            COALESCE(
                (SELECT SUM(pay.amount)
                 FROM payments pay
                 WHERE pay.bill_id = b.bill_id), 0
            ) AS paid_amount
     FROM bills b
     LEFT JOIN patients p ON b.patient_id = p.patient_id
     WHERE b.status = 'Unpaid'
     ORDER BY b.bill_id DESC"
);

$unpaidBills = $billQuery->fetchAll(PDO::FETCH_ASSOC);

// Get payment history
$payments = $conn->query(
    "SELECT pay.payment_id, pay.amount,
            pay.payment_date, pay.payment_method,
            b.bill_id, p.name AS patient_name
     FROM payments pay
     LEFT JOIN bills b ON pay.bill_id = b.bill_id
     LEFT JOIN patients p ON b.patient_id = p.patient_id
     ORDER BY pay.payment_id DESC"
)->fetchAll(PDO::FETCH_ASSOC);

// Total payments
$totalPayments = $conn->query(
    "SELECT COALESCE(SUM(amount), 0) FROM payments"
)->fetchColumn();

// Payment count
$paymentCount = $conn->query(
    "SELECT COUNT(*) FROM payments"
)->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Billing - Payments</title>

    <link rel="stylesheet" href="../css/style.css">

    <style>
        .box {
            background: white;
            padding: 22px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px #00000010;
            overflow-x: auto;
        }

        .message {
            background: #dbeafe;
            color: #123b65;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #eaf1f8;
        }

        .summary {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .summary .box {
            flex: 1;
            min-width: 180px;
        }

        .edit-form {
            display: grid;
            gap: 6px;
            min-width: 150px;
        }

        .edit-form input,
        .edit-form select {
            width: 100%;
            padding: 7px;
        }

        .delete-button {
            background: #b91c1c;
        }

        .delete-button:hover {
            background: #7f1d1d;
        }
    </style>
</head>

<body>

<div class="sidebar">
    <h2>Billing Panel</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="bills.php">Bills</a>
    <a href="payments.php" class="active">Payments</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="main">

    <h2>Payments Management</h2>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
        </div>
    <?php endif; ?>

    <div class="summary">

        <div class="box">
            <h3>Total Payments</h3>
            <h2><?php echo (int)$paymentCount; ?></h2>
        </div>

        <div class="box">
            <h3>Total Amount Received</h3>
            <h2>Rs. <?php echo number_format((float)$totalPayments, 2); ?></h2>
        </div>

    </div>

    <div class="box">

        <h3>Record New Payment</h3>

        <form method="POST">

            <label>Select Unpaid Bill</label>

            <select name="bill_id" required>
                <option value="">Select Bill</option>

                <?php foreach ($unpaidBills as $bill): ?>
                    <option value="<?php echo (int)$bill["bill_id"]; ?>">
                        <?php
                        echo "Bill #" . (int)$bill["bill_id"] .
                            " - " . htmlspecialchars($bill["patient_name"] ?? "N/A") .
                            " - Total: Rs. " . number_format((float)$bill["total_amount"], 2) .
                            " - Remaining: Rs. " .
                            number_format(
                                max(0, (float)$bill["total_amount"] - (float)$bill["paid_amount"]),
                                2
                            );
                        ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <label>Payment Amount</label>
            <input type="number" name="amount" min="0.01" step="0.01" required>

            <label>Payment Date</label>
            <input type="date" name="payment_date" required>

            <label>Payment Method</label>

            <select name="payment_method" required>
                <option value="">Select Method</option>
                <option value="Cash">Cash</option>
                <option value="Card">Card</option>
                <option value="Bank Transfer">Bank Transfer</option>
                <option value="Online">Online</option>
            </select>

            <button type="submit" name="add_payment">Record Payment</button>

        </form>

    </div>

    <div class="box">

        <h3>Payment History</h3>

        <div class="table-container">

            <table>

                <tr>
                    <th>Payment ID</th>
                    <th>Bill ID</th>
                    <th>Patient</th>
                    <th>Edit Payment</th>
                    <th>Delete</th>
                </tr>

                <?php if (count($payments) > 0): ?>

                    <?php foreach ($payments as $payment): ?>

                        <tr>

                            <td><?php echo (int)$payment["payment_id"]; ?></td>

                            <td><?php echo (int)$payment["bill_id"]; ?></td>

                            <td>
                                <?php echo htmlspecialchars($payment["patient_name"] ?? "N/A"); ?>
                            </td>

                            <td>

                                <form method="POST" class="edit-form">

                                    <input
                                        type="hidden"
                                        name="payment_id"
                                        value="<?php echo (int)$payment["payment_id"]; ?>"
                                    >

                                    <label>Amount</label>

                                    <input
                                        type="number"
                                        name="amount"
                                        min="0.01"
                                        step="0.01"
                                        value="<?php echo htmlspecialchars($payment["amount"]); ?>"
                                        required
                                    >

                                    <label>Date</label>

                                    <input
                                        type="date"
                                        name="payment_date"
                                        value="<?php echo htmlspecialchars($payment["payment_date"]); ?>"
                                        required
                                    >

                                    <label>Method</label>

                                    <select name="payment_method" required>

                                        <?php foreach ($allowedMethods as $method): ?>

                                            <option
                                                value="<?php echo htmlspecialchars($method); ?>"
                                                <?php echo ($payment["payment_method"] === $method) ? "selected" : ""; ?>
                                            >
                                                <?php echo htmlspecialchars($method); ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <button type="submit" name="edit_payment">
                                        Update
                                    </button>

                                </form>

                            </td>

                            <td>

                                <form
                                    method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this payment?');"
                                >

                                    <input
                                        type="hidden"
                                        name="payment_id"
                                        value="<?php echo (int)$payment["payment_id"]; ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="delete_payment"
                                        class="delete-button"
                                    >
                                        Delete
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5">No payments found.</td>
                    </tr>

                <?php endif; ?>

            </table>

        </div>

    </div>

</div>

</body>
</html>
