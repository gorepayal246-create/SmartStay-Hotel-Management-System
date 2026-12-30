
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

// Verify the booking form security token.
verifyCsrfToken();

$room_id = filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);
$check_in = $_POST['check_in'] ?? '';
$check_out = $_POST['check_out'] ?? '';

$valid_dates =
    preg_match('/^\d{4}-\d{2}-\d{2}$/', $check_in) &&
    preg_match('/^\d{4}-\d{2}-\d{2}$/', $check_out) &&
    checkdate((int)substr($check_in, 5, 2), (int)substr($check_in, 8, 2), (int)substr($check_in, 0, 4)) &&
    checkdate((int)substr($check_out, 5, 2), (int)substr($check_out, 8, 2), (int)substr($check_out, 0, 4));

if (!$room_id || !$valid_dates || $check_in < date('Y-m-d') || $check_out <= $check_in) {
    $error = "Invalid room or booking dates.";
} else {

    try {
        $conn->begin_transaction();

        // Lock the selected room while checking availability.
        $room_stmt = $conn->prepare(
            "SELECT id, room_number, room_type, price
             FROM rooms
             WHERE id = ? AND status = 'available'
             FOR UPDATE"
        );

        $room_stmt->bind_param("i", $room_id);
        $room_stmt->execute();

        $room_result = $room_stmt->get_result();
        $room = $room_result->fetch_assoc();
        $room_stmt->close();

        if (!$room) {
            throw new Exception("This room is not available.");
        }

        // Check for overlapping confirmed or active bookings.
        $check_stmt = $conn->prepare(
            "SELECT id
             FROM bookings
             WHERE room_id = ?
               AND status IN ('confirmed', 'checked_in')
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

        // Calculate nights and total amount.
        $start = new DateTime($check_in);
        $end = new DateTime($check_out);
        $nights = (int)$start->diff($end)->days;

        $total_amount = $nights * (float)$room['price'];
        $customer_id = (int)$_SESSION['user_id'];

        // Save the booking.
        $booking_stmt = $conn->prepare(
            "INSERT INTO bookings
             (customer_id, room_id, check_in, check_out, nights, total_amount, status)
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

        $conn->commit();

        header("Location: bookings.php?success=1");
        exit();

    } catch (Throwable $e) {

        $conn->rollback();
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Status - SmartStay</title>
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
        <h2 style="margin-bottom:15px;">Booking Status</h2>

        <p style="color:red; margin-bottom:20px;">
            <?php echo clean($error); ?>
        </p>

        <a href="search.php" class="btn">Search Again</a>
        <a href="dashboard.php" class="btn">Dashboard</a>
    </div>

</div>

</body>
</html>
