
<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isCustomer()) {
    redirect('login.php');
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirect('search.php');
}

verifyCsrfToken();

$room_id = filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);
$check_in = $_POST['check_in'] ?? '';
$check_out = $_POST['check_out'] ?? '';
$action = $_POST['action'] ?? '';
$transaction_id = trim($_POST['transaction_id'] ?? '');

$valid_dates =
    preg_match('/^\d{4}-\d{2}-\d{2}$/', $check_in) &&
    preg_match('/^\d{4}-\d{2}-\d{2}$/', $check_out) &&
    checkdate((int)substr($check_in, 5, 2), (int)substr($check_in, 8, 2), (int)substr($check_in, 0, 4)) &&
    checkdate((int)substr($check_out, 5, 2), (int)substr($check_out, 8, 2), (int)substr($check_out, 0, 4));

$step = ($action === 'online' || $action === 'submit_online') ? 'online' : 'payment';

if (!$room_id || !$valid_dates ||
    $check_in < date('Y-m-d') || $check_out <= $check_in) {
    $error = "Invalid room or booking dates.";
} elseif ($action === 'online') {
    $step = 'online';
} elseif ($action === 'pay_at_hotel' || $action === 'submit_online') {

    if ($action === 'submit_online' &&
        ($transaction_id === '' || strlen($transaction_id) > 100)) {
        $error = "Please enter a valid transaction ID.";
    } else {

        try {
            $conn->begin_transaction();

            $room_stmt = $conn->prepare(
                "SELECT id, price
                 FROM rooms
                 WHERE id = ? AND status = 'available'
                 FOR UPDATE"
            );

            $room_stmt->bind_param("i", $room_id);
            $room_stmt->execute();
            $room = $room_stmt->get_result()->fetch_assoc();
            $room_stmt->close();

            if (!$room) {
                throw new Exception("This room is not available.");
            }

            $check_stmt = $conn->prepare(
                "SELECT id FROM bookings
                 WHERE room_id = ?
                 AND status IN ('pending', 'confirmed', 'checked_in')
                 AND check_in < ?
                 AND check_out > ?
                 LIMIT 1"
            );

            $check_stmt->bind_param("iss", $room_id, $check_out, $check_in);
            $check_stmt->execute();
            $conflict = $check_stmt->get_result()->num_rows > 0;
            $check_stmt->close();

            if ($conflict) {
                throw new Exception("Sorry, this room has already been booked for those dates.");
            }

            $start = new DateTime($check_in);
            $end = new DateTime($check_out);
            $nights = (int)$start->diff($end)->days;
            $total_amount = $nights * (float)$room['price'];
            $customer_id = (int)$_SESSION['user_id'];

            if ($action === 'submit_online') {

                $duplicate_stmt = $conn->prepare(
                    "SELECT id FROM payments
                     WHERE transaction_id = ? LIMIT 1"
                );

                $duplicate_stmt->bind_param("s", $transaction_id);
                $duplicate_stmt->execute();
                $duplicate = $duplicate_stmt->get_result()->num_rows > 0;
                $duplicate_stmt->close();

                if ($duplicate) {
                    throw new Exception("This transaction ID has already been submitted.");
                }

                $booking_stmt = $conn->prepare(
                    "INSERT INTO bookings
                     (customer_id, room_id, check_in, check_out,
                      nights, total_amount, status, payment_method, payment_status)
                     VALUES (?, ?, ?, ?, ?, ?, 'confirmed', 'UPI', 'pending')"
                );

                $booking_stmt->bind_param(
                    "iissid",
                    $customer_id,
                    $room_id,
                    $check_in,
                    $check_out,
                    $nights,
                    $total_amount
                );

                $booking_stmt->execute();
                $booking_id = $conn->insert_id;
                $booking_stmt->close();

                $payment_stmt = $conn->prepare(
                    "INSERT INTO payments
                     (booking_id, amount, payment_method,
                      payment_date, transaction_id, verification_status)
                     VALUES (?, ?, 'UPI', NOW(), ?, 'pending')"
                );

                $payment_stmt->bind_param(
                    "ids",
                    $booking_id,
                    $total_amount,
                    $transaction_id
                );

                $payment_stmt->execute();
                $payment_stmt->close();

            } else {

                $booking_stmt = $conn->prepare(
                    "INSERT INTO bookings
                     (customer_id, room_id, check_in, check_out,
                      nights, total_amount, status)
                     VALUES (?, ?, ?, ?, ?, ?, 'confirmed')"
                );

                $booking_stmt->bind_param(
                    "iissid",
                    $customer_id,
                    $room_id,
                    $check_in,
                    $check_out,
                    $nights,
                    $total_amount
                );

                $booking_stmt->execute();
                $booking_stmt->close();
            }

            $conn->commit();

            header("Location: bookings.php?success=1");
            exit();

        } catch (Throwable $e) {
            $conn->rollback();
            $error = $e->getMessage();

            if ($action === 'submit_online') {
                $step = 'online';
            }
        }
    }

} else {
    $error = "Please select a payment method.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - SmartStay</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="container">
        <div class="logo">SmartStay</div>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="search.php">Search Rooms</a>
            <a href="bookings.php">My Bookings</a>
        </div>
    </div>
</nav>

<div class="container" style="max-width:650px; padding:50px 0;">
    <div class="card">

        <h2 style="margin-bottom:20px;">Choose Payment Method</h2>

        <?php if ($error !== ''): ?>
            <p style="color:red; margin-bottom:15px;">
                <?php echo clean($error); ?>
            </p>
        <?php endif; ?>

        <?php if ($step === 'payment'): ?>

            <p style="margin-bottom:20px;">
                Please select how you want to pay.
            </p>

            <form method="POST" action="book.php">
                <input type="hidden" name="csrf_token"
                       value="<?php echo clean($_SESSION['csrf_token'] ?? ''); ?>">
                <input type="hidden" name="room_id" value="<?php echo $room_id; ?>">
                <input type="hidden" name="check_in" value="<?php echo clean($check_in); ?>">
                <input type="hidden" name="check_out" value="<?php echo clean($check_out); ?>">

                <button type="submit" name="action"
                        value="pay_at_hotel" class="btn">
                    Pay at Hotel
                </button>

                <button type="submit" name="action"
                        value="online" class="btn">
                    Pay Online - PhonePe
                </button>
            </form>

        <?php else: ?>

            <h3>Pay Online Using PhonePe</h3>

            <p style="margin:15px 0;">
                Scan the QR code using your PhonePe app.
            </p>

            <div style="text-align:center; margin:20px 0;">
                <img src="../assets/images/phonepe-qr.png"
                     alt="PhonePe QR Code"
                     style="width:250px; max-width:100%;">
            </div>

            <p style="margin-bottom:15px;">
                After payment, enter your transaction ID.
            </p>

            <form method="POST" action="book.php">

                <input type="hidden" name="csrf_token"
                       value="<?php echo clean($_SESSION['csrf_token'] ?? ''); ?>">
                <input type="hidden" name="room_id" value="<?php echo $room_id; ?>">
                <input type="hidden" name="check_in" value="<?php echo clean($check_in); ?>">
                <input type="hidden" name="check_out" value="<?php echo clean($check_out); ?>">

                <label for="transaction_id">Transaction ID</label>

                <input type="text" id="transaction_id"
                       name="transaction_id" maxlength="100"
                       required placeholder="Enter transaction ID"
                       style="width:100%; padding:12px; margin:10px 0 20px;">

                <button type="submit" name="action"
                        value="submit_online" class="btn">
                    Submit Transaction ID
                </button>
            </form>

        <?php endif; ?>

        <div style="margin-top:20px;">
            <a href="search.php" class="btn">Back to Search</a>
        </div>

    </div>
</div>

</body>
</html>
