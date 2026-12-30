
<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isAdmin()) {
    redirect('login.php');
}

$bookingId = (int)($_GET['booking_id'] ?? $_POST['booking_id'] ?? 0);

if ($bookingId <= 0) {
    die("Invalid booking ID.");
}

$message = '';
$messageType = '';

// Record payment safely in both tables
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $paymentMethod = $_POST['payment_method'] ?? '';
    $allowedMethods = ['Cash', 'UPI', 'Card'];

    if (!in_array($paymentMethod, $allowedMethods, true)) {

        $message = "Please select a valid payment method.";
        $messageType = "error";

    } else {

        try {
            $conn->begin_transaction();

            // Lock booking to prevent duplicate payments
            $stmt = $conn->prepare(
                "SELECT status, payment_status, total_amount
                 FROM bookings
                 WHERE id = ?
                 FOR UPDATE"
            );

            $stmt->bind_param("i", $bookingId);
            $stmt->execute();
            $paymentBooking = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$paymentBooking) {
                throw new Exception("Booking not found.");

            } elseif ($paymentBooking['status'] !== 'checked_out') {
                throw new Exception("Customer must check out before payment.");

            } elseif ($paymentBooking['payment_status'] !== 'pending') {
                throw new Exception("Payment has already been recorded.");
            }

            $amount = (float)$paymentBooking['total_amount'];

            // Insert payment record
            $insert = $conn->prepare(
                "INSERT INTO payments
                 (booking_id, amount, payment_method)
                 VALUES (?, ?, ?)"
            );

            $insert->bind_param(
                "ids",
                $bookingId,
                $amount,
                $paymentMethod
            );

            if (!$insert->execute()) {
                throw new Exception("Unable to save payment record.");
            }

            $insert->close();

            // Update booking payment status
            $update = $conn->prepare(
                "UPDATE bookings
                 SET payment_status = 'paid',
                     payment_method = ?,
                     paid_at = NOW()
                 WHERE id = ?
                 AND payment_status = 'pending'"
            );

            $update->bind_param("si", $paymentMethod, $bookingId);

            if (!$update->execute() || $update->affected_rows !== 1) {
                throw new Exception("Unable to update booking payment status.");
            }

            $update->close();

            $conn->commit();

            $message = "Payment recorded successfully.";
            $messageType = "success";

        } catch (Throwable $e) {

            $conn->rollback();

            $message = $e->getMessage();
            $messageType = "error";
        }
    }
}

// Fetch booking details
$stmt = $conn->prepare(
    "SELECT
        b.id,
        b.check_in,
        b.check_out,
        b.nights,
        b.total_amount,
        b.status,
        b.payment_status,
        b.payment_method,
        b.paid_at,
        c.name AS customer_name,
        c.email,
        c.phone,
        r.room_number,
        r.room_type
     FROM bookings b
     INNER JOIN customers c ON b.customer_id = c.id
     INNER JOIN rooms r ON b.room_id = r.id
     WHERE b.id = ?"
);

$stmt->bind_param("i", $bookingId);
$stmt->execute();

$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$booking) {
    die("Booking not found.");
}

if ($booking['status'] !== 'checked_out') {
    die("A bill can be generated only after customer checkout.");
}

// Use the original amount saved when the booking was created
$totalAmount = (float)$booking['total_amount'];

$pricePerNight = (int)$booking['nights'] > 0
    ? $totalAmount / (int)$booking['nights']
    : 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Bill - <?php echo clean(APP_NAME); ?></title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .bill-container {
            max-width: 750px;
            margin: 40px auto;
            padding: 30px;
        }

        .bill-header {
            text-align: center;
            margin-bottom: 25px;
        }

        .bill-header h2 {
            color: #102a43;
        }

        .bill-details {
            margin: 25px 0;
            line-height: 2;
        }

        .bill-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .bill-table th,
        .bill-table td {
            padding: 14px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        .bill-table th {
            background: #102a43;
            color: white;
        }

        .total-row {
            font-size: 18px;
            font-weight: bold;
        }

        .payment-section {
            margin-top: 30px;
        }

        .message {
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
        }

        .success {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .error {
            background: #ffebee;
            color: #c62828;
        }

        .print-btn {
            margin-top: 15px;
        }

        @media print {
            .navbar,
            .payment-form,
            .back-link,
            .no-print {
                display: none !important;
            }

            body {
                background: white;
            }

            .bill-container {
                box-shadow: none;
                margin: 0 auto;
            }
        }
    </style>
</head>

<body>

<nav class="navbar no-print">
    <div class="container">
        <div class="logo">SmartStay Admin</div>

        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="bookings.php">Bookings</a>
            <a href="../logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="bill-container card">

    <div class="bill-header">
        <h2>SmartStay Hotel</h2>
        <p>Customer Final Bill</p>
        <p>Booking ID: #<?php echo (int)$booking['id']; ?></p>
    </div>

    <?php if ($message !== ''): ?>
        <div class="message <?php echo clean($messageType); ?>">
            <?php echo clean($message); ?>
        </div>
    <?php endif; ?>

    <hr>

    <div class="bill-details">

        <h3>Customer Details</h3>

        <p><strong>Name:</strong>
            <?php echo clean($booking['customer_name']); ?>
        </p>

        <p><strong>Email:</strong>
            <?php echo clean($booking['email']); ?>
        </p>

        <p><strong>Phone:</strong>
            <?php echo clean($booking['phone']); ?>
        </p>

        <br>

        <h3>Stay Details</h3>

        <p><strong>Room Number:</strong>
            <?php echo clean($booking['room_number']); ?>
        </p>

        <p><strong>Room Type:</strong>
            <?php echo clean($booking['room_type']); ?>
        </p>

        <p><strong>Check-in:</strong>
            <?php echo clean($booking['check_in']); ?>
        </p>

        <p><strong>Check-out:</strong>
            <?php echo clean($booking['check_out']); ?>
        </p>

        <p><strong>Number of Nights:</strong>
            <?php echo (int)$booking['nights']; ?>
        </p>

    </div>

    <h3>Bill Summary</h3>

    <table class="bill-table">

        <tr>
            <th>Description</th>
            <th>Amount</th>
        </tr>

        <tr>
            <td>
                Room Charges
                (<?php echo (int)$booking['nights']; ?> nights
                × ₹<?php echo number_format($pricePerNight, 2); ?>)
            </td>

            <td>
                ₹<?php echo number_format($totalAmount, 2); ?>
            </td>
        </tr>

        <tr class="total-row">
            <td>Total Amount</td>
            <td>₹<?php echo number_format($totalAmount, 2); ?></td>
        </tr>

    </table>

    <div class="payment-section">

        <h3>Payment Details</h3>

        <?php if ($booking['payment_status'] === 'paid'): ?>

            <p><strong>Payment Status:</strong> Paid</p>

            <p><strong>Payment Method:</strong>
                <?php echo clean($booking['payment_method']); ?>
            </p>

            <p><strong>Paid At:</strong>
                <?php echo clean($booking['paid_at']); ?>
            </p>

            <button class="btn print-btn no-print"
                    onclick="window.print()">
                Print Bill
            </button>

        <?php else: ?>

            <p><strong>Payment Status:</strong> Pending</p>

            <form method="POST" class="payment-form">

                <input type="hidden" name="booking_id"
                       value="<?php echo (int)$booking['id']; ?>">

                <label>Select Payment Method</label>

                <select name="payment_method" required>
                    <option value="">Choose Payment Method</option>
                    <option value="Cash">Cash</option>
                    <option value="UPI">UPI</option>
                    <option value="Card">Card</option>
                </select>

                <button type="submit" class="btn"
                        onclick="return confirm('Confirm that payment has been received?');">
                    Record Payment
                </button>

            </form>

        <?php endif; ?>

    </div>

    <div class="no-print">
        <a href="bookings.php" class="back-link">
            ← Back to Bookings
        </a>
    </div>

    <p style="text-align:center; margin-top:30px;">
        Thank you for staying with SmartStay Hotel!
    </p>

</div>

</body>
</html>
