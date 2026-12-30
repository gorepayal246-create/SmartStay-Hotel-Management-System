
<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isAdmin()) {
    redirect('login.php');
}

$message = '';
$messageType = '';

// Handle payment verification or rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrfToken();

    $payment_id = (int)($_POST['payment_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($payment_id > 0 && in_array($action, ['verify', 'reject'])) {

        try {
            $conn->begin_transaction();

            $stmt = $conn->prepare(
                "SELECT booking_id, verification_status
                 FROM payments
                 WHERE id = ?
                 FOR UPDATE"
            );

            $stmt->bind_param("i", $payment_id);
            $stmt->execute();

            $payment = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$payment || $payment['verification_status'] !== 'pending') {
                throw new Exception("Payment is not pending.");
            }

            $booking_id = (int)$payment['booking_id'];

            if ($action === 'verify') {

                $stmt = $conn->prepare(
                    "UPDATE payments
                     SET verification_status = 'verified'
                     WHERE id = ?"
                );

                $stmt->bind_param("i", $payment_id);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare(
                    "UPDATE bookings
                     SET payment_status = 'paid',
                         payment_method = 'UPI',
                         paid_at = NOW()
                     WHERE id = ?"
                );

                $stmt->bind_param("i", $booking_id);
                $stmt->execute();
                $stmt->close();

                $message = "Payment verified successfully!";

            } else {

                $stmt = $conn->prepare(
                    "UPDATE payments
                     SET verification_status = 'rejected'
                     WHERE id = ?"
                );

                $stmt->bind_param("i", $payment_id);
                $stmt->execute();
                $stmt->close();

                $message = "Payment rejected.";
            }

            $conn->commit();
            $messageType = 'success';

        } catch (Exception $e) {

            $conn->rollback();
            $message = $e->getMessage();
            $messageType = 'error';
        }

    } else {
        $message = "Invalid request.";
        $messageType = 'error';
    }
}

// Get all pending payments
$sql = "SELECT
            p.id AS payment_id,
            p.booking_id,
            p.amount,
            p.payment_method,
            p.payment_date,
            p.transaction_id,
            c.name AS customer_name,
            c.phone AS customer_phone,
            b.check_in,
            b.check_out
        FROM payments p
        INNER JOIN bookings b ON p.booking_id = b.id
        INNER JOIN customers c ON b.customer_id = c.id
        WHERE p.verification_status = 'pending'
        ORDER BY p.payment_date DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Verify Payments - SmartStay</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6fa;
            margin: 0;
            padding: 25px;
        }

        h2 {
            color: #142b50;
        }

        .container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #142b50;
            color: white;
        }

        button {
            padding: 8px 14px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            color: white;
        }

        .verify {
            background: #198754;
        }

        .reject {
            background: #dc3545;
        }

        .message {
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
        }

        .success {
            background: #d1e7dd;
            color: #0f5132;
        }

        .error {
            background: #f8d7da;
            color: #842029;
        }

        a {
            color: #142b50;
        }
    </style>
</head>

<body>

<h2>SmartStay - Payment Verification</h2>

<p><a href="bookings.php">← Back to Bookings</a></p>

<div class="container">

    <?php if ($message !== ''): ?>
        <div class="message <?php echo $messageType; ?>">
            <?php echo clean($message); ?>
        </div>
    <?php endif; ?>

    <h3>Pending Online Payments</h3>

    <?php if ($result && $result->num_rows > 0): ?>

    <table>
        <tr>
            <th>Payment ID</th>
            <th>Booking ID</th>
            <th>Customer</th>
            <th>Amount</th>
            <th>Transaction ID</th>
            <th>Payment Date</th>
            <th>Action</th>
        </tr>

        <?php while ($row = $result->fetch_assoc()): ?>

        <tr>
            <td><?php echo (int)$row['payment_id']; ?></td>

            <td><?php echo (int)$row['booking_id']; ?></td>

            <td>
                <?php echo clean($row['customer_name']); ?><br>
                <?php echo clean($row['customer_phone']); ?>
            </td>

            <td>
                ₹<?php echo number_format((float)$row['amount'], 2); ?>
            </td>

            <td>
                <?php echo clean($row['transaction_id']); ?>
            </td>

            <td>
                <?php echo clean($row['payment_date']); ?>
            </td>

            <td>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="csrf_token"
                           value="<?php echo clean($_SESSION['csrf_token'] ?? ''); ?>">

                    <input type="hidden" name="payment_id"
                           value="<?php echo (int)$row['payment_id']; ?>">

                    <button type="submit" name="action"
                            value="verify" class="verify"
                            onclick="return confirm('Verify this payment?');">
                        Verify
                    </button>

                    <button type="submit" name="action"
                            value="reject" class="reject"
                            onclick="return confirm('Reject this payment?');">
                        Reject
                    </button>
                </form>
            </td>
        </tr>

        <?php endwhile; ?>

    </table>

    <?php else: ?>

        <p>No pending online payments found.</p>

    <?php endif; ?>

</div>

</body>
</html>
