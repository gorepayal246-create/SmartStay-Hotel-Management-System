
<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isCustomer()) {
    redirect('login.php');
}

$customer_id = (int)$_SESSION['user_id'];
$error = "";
$success = "";

// Handle booking cancellation
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST['cancel_booking'])) {

    verifyCsrfToken();

    $booking_id = filter_input(
        INPUT_POST,
        'booking_id',
        FILTER_VALIDATE_INT
    );

    if ($booking_id) {

        $stmt = $conn->prepare(
            "UPDATE bookings
             SET status = 'cancelled'
             WHERE id = ?
               AND customer_id = ?
               AND status = 'confirmed'
               AND check_in > CURDATE()"
        );

        $stmt->bind_param("ii", $booking_id, $customer_id);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            $success = "Booking cancelled successfully.";
        } else {
            $error = "This booking cannot be cancelled.";
        }

        $stmt->close();

    } else {
        $error = "Invalid booking.";
    }
}

// Get customer's bookings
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
        r.room_number,
        r.room_type
     FROM bookings b
     INNER JOIN rooms r ON b.room_id = r.id
     WHERE b.customer_id = ?
     ORDER BY b.id DESC"
);

$stmt->bind_param("i", $customer_id);
$stmt->execute();

$result = $stmt->get_result();
$bookings = [];

while ($row = $result->fetch_assoc()) {
    $bookings[] = $row;
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Bookings - SmartStay</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<nav class="navbar">
    <div class="container">

        <div class="logo">SmartStay</div>

        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="search.php">Find Rooms</a>
            <a href="bookings.php">My Bookings</a>
            <a href="../logout.php">Logout</a>
        </div>

    </div>
</nav>

<div class="container" style="padding:40px 0;">

    <h1 style="margin-bottom:10px;">My Bookings</h1>

    <p style="margin-bottom:25px;">
        View and manage your hotel reservations.
    </p>

    <?php if ($success !== ""): ?>
        <p style="color:green; margin-bottom:15px;">
            <?php echo clean($success); ?>
        </p>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <p style="color:red; margin-bottom:15px;">
            <?php echo clean($error); ?>
        </p>
    <?php endif; ?>

    <?php if (count($bookings) > 0): ?>

        <?php foreach ($bookings as $booking): ?>

            <?php
            $method = strtolower(trim($booking['payment_method'] ?? ''));

            if ($method === 'upi') {
                $payment_display = 'Online Payment (PhonePe)';
            } elseif ($method !== '') {
                $payment_display = $booking['payment_method'];
            } else {
                $payment_display = 'Pay at Hotel';
            }

            $payment_status = strtolower(
                trim($booking['payment_status'] ?? 'pending')
            );
            ?>

            <div class="card" style="margin-bottom:20px;">

                <h3 style="margin-bottom:15px;">
                    Booking #<?php echo (int)$booking['id']; ?>
                </h3>

                <p>
                    Room Number:
                    <?php echo clean($booking['room_number']); ?>
                </p>

                <p>
                    Room Type:
                    <?php echo clean($booking['room_type']); ?>
                </p>

                <p>
                    Check-in:
                    <?php echo clean($booking['check_in']); ?>
                </p>

                <p>
                    Check-out:
                    <?php echo clean($booking['check_out']); ?>
                </p>

                <p>
                    Number of Nights:
                    <?php echo (int)$booking['nights']; ?>
                </p>

                <p>
                    Total Amount:
                    ₹<?php echo number_format((float)$booking['total_amount'], 2); ?>
                </p>

                <p style="margin:12px 0;">
                    Booking Status:
                    <strong>
                        <?php echo ucfirst(clean($booking['status'])); ?>
                    </strong>
                </p>

                <!-- Payment Information -->

                <p style="margin:10px 0;">
                    Payment Method:
                    <strong>
                        <?php echo clean($payment_display); ?>
                    </strong>
                </p>

                <p style="margin:10px 0;">
                    Payment Status:
                    <strong style="color:<?php
                        echo $payment_status === 'paid'
                            ? 'green'
                            : '#c0392b';
                    ?>;">
                        <?php echo ucfirst(clean($payment_status)); ?>
                    </strong>
                </p>

                <?php if ($method === 'upi' && $payment_status !== 'paid'): ?>

                    <p style="color:#666; margin-bottom:12px;">
                        Your PhonePe transaction ID has been submitted.
                        Payment is awaiting confirmation.
                    </p>

                <?php elseif ($payment_status !== 'paid'): ?>

                    <p style="color:#666; margin-bottom:12px;">
                        Payment will be collected at the hotel.
                    </p>

                <?php endif; ?>

                <!-- Cancel Booking -->

                <?php if (
                    $booking['status'] === 'confirmed' &&
                    $booking['check_in'] > date('Y-m-d')
                ): ?>

                    <form method="POST"
                          onsubmit="return confirm('Are you sure you want to cancel this booking?');">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?php echo clean(csrfToken()); ?>">

                        <input type="hidden"
                               name="booking_id"
                               value="<?php echo (int)$booking['id']; ?>">

                        <button type="submit"
                                name="cancel_booking"
                                value="1"
                                class="btn"
                                style="background:#c0392b;">

                            Cancel Booking

                        </button>

                    </form>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="card">

            <h3>No Bookings Found</h3>

            <p style="margin:15px 0;">
                You haven't made any hotel reservations yet.
            </p>

            <a href="search.php" class="btn">
                Find a Room
            </a>

        </div>

    <?php endif; ?>

</div>

</body>
</html>
