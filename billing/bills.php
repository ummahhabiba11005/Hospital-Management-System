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

// Validate date
function validBillDate($date) {
    $dateObject = DateTime::createFromFormat("!Y-m-d", $date);
    return $dateObject && $dateObject->format("Y-m-d") === $date;
}

// CREATE BILL
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_bill"])) {

    $patientId = (int)($_POST["patient_id"] ?? 0);
    $amount = $_POST["total_amount"] ?? "";
    $billDate = trim($_POST["bill_date"] ?? "");

    if (
        $patientId <= 0 ||
        $amount === "" ||
        !is_numeric($amount) ||
        (float)$amount <= 0 ||
        !validBillDate($billDate)
    ) {
        $message = "Please enter all bill details correctly.";
    } else {
        try {
            $checkPatient = $conn->prepare(
                "SELECT patient_id FROM patients WHERE patient_id = ?"
            );
            $checkPatient->execute([$patientId]);

            if (!$checkPatient->fetch()) {
                $message = "Selected patient does not exist.";
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO bills
                     (patient_id, total_amount, bill_date, status)
                     VALUES (?, ?, ?, 'Unpaid')"
                );

                $stmt->execute([
                    $patientId,
                    (float)$amount,
                    $billDate
                ]);

                logActivity(
                    $conn,
                    $userId,
                    "Bill created for patient ID: " . $patientId
                );

                $message = "New bill created successfully.";
            }
        } catch (PDOException $e) {
            $message = "Unable to create bill.";
        }
    }
}

// EDIT BILL
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["edit_bill"])) {

    $billId = (int)($_POST["bill_id"] ?? 0);
    $patientId = (int)($_POST["patient_id"] ?? 0);
    $amount = $_POST["total_amount"] ?? "";
    $billDate = trim($_POST["bill_date"] ?? "");

    if (
        $billId <= 0 ||
        $patientId <= 0 ||
        $amount === "" ||
        !is_numeric($amount) ||
        (float)$amount <= 0 ||
        !validBillDate($billDate)
    ) {
        $message = "Please enter valid bill details.";
    } else {
        try {
            $conn->beginTransaction();

            $lock = $conn->prepare(
                "SELECT bill_id FROM bills
                 WHERE bill_id = ? FOR UPDATE"
            );
            $lock->execute([$billId]);

            if (!$lock->fetch()) {
                throw new Exception("Bill not found.");
            }

            $patientCheck = $conn->prepare(
                "SELECT patient_id FROM patients WHERE patient_id = ?"
            );
            $patientCheck->execute([$patientId]);

            if (!$patientCheck->fetch()) {
                throw new Exception("Selected patient does not exist.");
            }

            $paidQuery = $conn->prepare(
                "SELECT COALESCE(SUM(amount), 0)
                 FROM payments WHERE bill_id = ?"
            );
            $paidQuery->execute([$billId]);
            $alreadyPaid = (float)$paidQuery->fetchColumn();

            $newAmount = (float)$amount;

            if ($newAmount + 0.001 < $alreadyPaid) {
                throw new Exception(
                    "Bill amount cannot be less than the amount already paid."
                );
            }

            $status = ($alreadyPaid >= $newAmount) ? "Paid" : "Unpaid";

            $update = $conn->prepare(
                "UPDATE bills
                 SET patient_id = ?, total_amount = ?,
                     bill_date = ?, status = ?
                 WHERE bill_id = ?"
            );

            $update->execute([
                $patientId,
                $newAmount,
                $billDate,
                $status,
                $billId
            ]);

            $conn->commit();

            logActivity(
                $conn,
                $userId,
                "Bill updated. Bill ID: " . $billId
            );

            $message = "Bill updated successfully.";

        } catch (Exception $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $message = $e instanceof PDOException
                ? "Unable to update bill."
                : $e->getMessage();
        }
    }
}

// DELETE BILL
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_bill"])) {

    $billId = (int)($_POST["bill_id"] ?? 0);

    if ($billId <= 0) {
        $message = "Invalid bill.";
    } else {
        try {
            $conn->beginTransaction();

            $lock = $conn->prepare(
                "SELECT bill_id FROM bills
                 WHERE bill_id = ? FOR UPDATE"
            );
            $lock->execute([$billId]);

            if (!$lock->fetch()) {
                throw new Exception("Bill not found.");
            }

            $paymentCheck = $conn->prepare(
                "SELECT COUNT(*) FROM payments WHERE bill_id = ?"
            );
            $paymentCheck->execute([$billId]);

            if ((int)$paymentCheck->fetchColumn() > 0) {
                throw new Exception(
                    "This bill has payment records and cannot be deleted."
                );
            }

            $delete = $conn->prepare(
                "DELETE FROM bills WHERE bill_id = ?"
            );
            $delete->execute([$billId]);

            $conn->commit();

            logActivity(
                $conn,
                $userId,
                "Bill deleted. Bill ID: " . $billId
            );

            $message = "Bill deleted successfully.";

        } catch (Exception $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $message = $e instanceof PDOException
                ? "Unable to delete bill."
                : $e->getMessage();
        }
    }
}

// Get patients
$patients = $conn->query(
    "SELECT patient_id, name FROM patients ORDER BY name"
)->fetchAll(PDO::FETCH_ASSOC);

// Get all bills
$sql = "SELECT
            b.bill_id,
            b.patient_id,
            b.total_amount,
            b.bill_date,
            b.status,
            p.name AS patient_name
        FROM bills b
        LEFT JOIN patients p ON b.patient_id = p.patient_id
        ORDER BY b.bill_id DESC";

$bills = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// Total bills
$totalBills = $conn->query(
    "SELECT COUNT(*) FROM bills"
)->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Billing - Bills Management</title>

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
            min-width: 900px;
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

        .paid {
            color: green;
            font-weight: bold;
        }

        .unpaid {
            color: #c2410c;
            font-weight: bold;
        }

        .edit-form {
            min-width: 170px;
            display: grid;
            gap: 7px;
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
    <a href="bills.php" class="active">Bills</a>
    <a href="payments.php">Payments</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="main">

    <h2>Bills Management</h2>

    <div class="box">
        <h3>Total Bills: <?php echo (int)$totalBills; ?></h3>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
        </div>
    <?php endif; ?>

    <div class="box">

        <h3>Create New Bill</h3>

        <form method="POST">

            <label>Select Patient</label>

            <select name="patient_id" required>
                <option value="">Select Patient</option>

                <?php foreach ($patients as $patient): ?>
                    <option value="<?php echo (int)$patient["patient_id"]; ?>">
                        <?php echo htmlspecialchars($patient["name"], ENT_QUOTES, "UTF-8"); ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <label>Total Amount</label>

            <input
                type="number"
                name="total_amount"
                min="0.01"
                step="0.01"
                required
            >

            <label>Bill Date</label>

            <input
                type="date"
                name="bill_date"
                required
            >

            <button type="submit" name="add_bill">
                Create Bill
            </button>

        </form>

    </div>

    <div class="box">

        <h3>All Bills</h3>

        <div class="table-container">

            <table>

                <tr>
                    <th>Bill ID</th>
                    <th>Patient</th>
                    <th>Amount</th>
                    <th>Bill Date</th>
                    <th>Status</th>
                    <th>Edit Bill</th>
                    <th>Delete</th>
                </tr>

                <?php if (count($bills) > 0): ?>

                    <?php foreach ($bills as $bill): ?>

                        <tr>

                            <td>
                                <?php echo (int)$bill["bill_id"]; ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $bill["patient_name"] ?? "N/A",
                                    ENT_QUOTES,
                                    "UTF-8"
                                );
                                ?>
                            </td>

                            <td>
                                Rs. <?php echo number_format((float)$bill["total_amount"], 2); ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $bill["bill_date"] ?? "",
                                    ENT_QUOTES,
                                    "UTF-8"
                                );
                                ?>
                            </td>

                            <td class="<?php echo ($bill["status"] === "Paid") ? "paid" : "unpaid"; ?>">
                                <?php echo htmlspecialchars($bill["status"] ?? "Unpaid"); ?>
                            </td>

                            <td>

                                <form method="POST" class="edit-form">

                                    <input
                                        type="hidden"
                                        name="bill_id"
                                        value="<?php echo (int)$bill["bill_id"]; ?>"
                                    >

                                    <label>Patient</label>

                                    <select name="patient_id" required>

                                        <?php foreach ($patients as $patient): ?>

                                            <option
                                                value="<?php echo (int)$patient["patient_id"]; ?>"
                                                <?php echo ((int)$bill["patient_id"] === (int)$patient["patient_id"]) ? "selected" : ""; ?>
                                            >
                                                <?php echo htmlspecialchars($patient["name"]); ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <label>Amount</label>

                                    <input
                                        type="number"
                                        name="total_amount"
                                        min="0.01"
                                        step="0.01"
                                        value="<?php echo htmlspecialchars($bill["total_amount"]); ?>"
                                        required
                                    >

                                    <label>Date</label>

                                    <input
                                        type="date"
                                        name="bill_date"
                                        value="<?php echo htmlspecialchars($bill["bill_date"]); ?>"
                                        required
                                    >

                                    <button type="submit" name="edit_bill">
                                        Update
                                    </button>

                                </form>

                            </td>

                            <td>

                                <form
                                    method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this bill?');"
                                >

                                    <input
                                        type="hidden"
                                        name="bill_id"
                                        value="<?php echo (int)$bill["bill_id"]; ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="delete_bill"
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
                        <td colspan="7">No bills found.</td>
                    </tr>

                <?php endif; ?>

            </table>

        </div>

        <p>
            Bill status updates automatically when payments are recorded.
            Bills with payment records cannot be deleted.
        </p>

    </div>

</div>

</body>
</html>
