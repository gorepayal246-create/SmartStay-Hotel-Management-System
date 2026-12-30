
<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isAdmin()) {
    redirect('login.php');
}

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    $transitions = [
        'checkin' => ['confirmed', 'checked_in'],
        'checkout' => ['checked_in', 'checked_out'],
        'cancel' => ['confirmed', 'cancelled']
    ];

    if ($bookingId > 0 && isset($transitions[$action])) {

        [$from, $to] = $transitions[$action];

        $stmt = $conn->prepare(
            "SELECT check_in, check_out, status
             FROM bookings WHERE id = ?"
        );

        $stmt->bind_param("i", $bookingId);
        $stmt->execute();
        $booking = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$booking || $booking['status'] !== $from) {
            $message = "Booking cannot be updated.";
            $messageType = "error";
        } else {

            $today = date('Y-m-d');
            $validDate = true;

            if ($action === 'checkin') {
                $validDate = (
                    $today >= $booking['check_in'] &&
                    $today < $booking['check_out']
                );
            }

            if ($action === 'checkout') {
                $validDate = ($today >= $booking['check_in']);
            }

            if ($validDate) {

                $update = $conn->prepare(
                    "UPDATE bookings SET status = ?
                     WHERE id = ? AND status = ?"
                );

                $update->bind_param("sis", $to, $bookingId, $from);
                $update->execute();

                if ($update->affected_rows === 1) {
                    $message = "Booking status updated successfully.";
                    $messageType = "success";
                } else {
                    $message = "Unable to update booking.";
                    $messageType = "error";
                }

                $update->close();

            } else {
                $message = "Action is not allowed for these booking dates.";
                $messageType = "error";
            }
        }
    }
}

$sql = "
    SELECT
        b.id, b.check_in, b.check_out,
        b.nights, b.total_amount, b.status,
        b.payment_status,
        c.name AS customer_name,
        c.phone,
        r.room_number,
        r.room_type
    FROM bookings b
    INNER JOIN customers c ON b.customer_id = c.id
    INNER JOIN rooms r ON b.room_id = r.id
    ORDER BY b.id DESC
";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .page-content {
            width: 95%;
            max-width: 1250px;
            margin: 35px auto;
        }

        .table-wrapper {
            overflow-x: auto;
            margin-top: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th, td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: #102a43;
            color: white;
        }

        .status {
            padding: 6px 10px;
            border-radius: 5px;
            font-size: 13px;
        }

        .confirmed { background: #e3f2fd; }
        .checked_in { background: #e8f5e9; }
        .checked_out { background: #eee; }
        .cancelled { background: #ffebee; }

        .action-btn {
            display: inline-block;
            padding: 7px 10px;
            border: none;
            border-radius: 4px;
            color: white;
            cursor: pointer;
            margin: 3px;
            text-decoration: none;
            font-size: 13px;
        }

        .checkin-btn { background: #176b87; }
        .checkout-btn { background: #287a46; }
        .cancel-btn { background: #c0392b; }
        .bill-btn { background: #6c4ba5; }

        .message {
            padding: 12px;
            margin: 15px 0;
        }

        .success { background: #e8f5e9; }
        .error { background: #ffebee; }
    </style>
</head>

<body>

<nav class="navbar">
    <div class="container">
        <div class="logo">SmartStay Admin</div>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="rooms.php">Rooms</a>
            <a href="customers.php">Customers</a>
            <a href="../logout.php">Logout</a>
        </div>
    </div>
</nav>

<main class="page-content">

    <h2>Manage Bookings</h2>
    <p>View and manage all customer reservations.</p>

    <?php if ($message !== ''): ?>
        <div class="message <?php echo clean($messageType); ?>">
            <?php echo clean($message); ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <h3>All Customer Bookings</h3>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Room</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Nights</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($result && $result->num_rows > 0): ?>

                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo (int)$row['id']; ?></td>
                            <td><?php echo clean($row['customer_name']); ?></td>
                            <td><?php echo clean($row['phone']); ?></td>
                            <td>
                                <?php echo clean($row['room_number']); ?>
                                (<?php echo clean($row['room_type']); ?>)
                            </td>
                            <td><?php echo clean($row['check_in']); ?></td>
                            <td><?php echo clean($row['check_out']); ?></td>
                            <td><?php echo (int)$row['nights']; ?></td>
                            <td>₹<?php echo number_format((float)$row['total_amount'], 2); ?></td>
                            <td>
                                <span class="status <?php echo clean($row['status']); ?>">
                                    <?php echo clean(ucfirst(str_replace('_', ' ', $row['status']))); ?>
                                </span>
                            </td>

                            <td>
                                <?php if ($row['status'] === 'confirmed'): ?>

                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="booking_id"
                                               value="<?php echo (int)$row['id']; ?>">
                                        <input type="hidden" name="action" value="checkin">
                                        <button class="action-btn checkin-btn">
                                            Check In
                                        </button>
                                    </form>

                                    <form method="POST" style="display:inline"
                                          onsubmit="return confirm('Cancel booking?');">
                                        <input type="hidden" name="booking_id"
                                               value="<?php echo (int)$row['id']; ?>">
                                        <input type="hidden" name="action" value="cancel">
                                        <button class="action-btn cancel-btn">
                                            Cancel
                                        </button>
                                    </form>

                                <?php elseif ($row['status'] === 'checked_in'): ?>

                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="booking_id"
                                               value="<?php echo (int)$row['id']; ?>">
                                        <input type="hidden" name="action" value="checkout">
                                        <button class="action-btn checkout-btn">
                                            Check Out
                                        </button>
                                    </form>

                                <?php elseif ($row['status'] === 'checked_out'): ?>

                                    <a class="action-btn bill-btn"
                                       href="bill.php?booking_id=<?php echo (int)$row['id']; ?>">
                                        <?php echo $row['payment_status'] === 'paid'
                                            ? 'View Bill'
                                            : 'Generate Bill'; ?>
                                    </a>

                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="10">No bookings found.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <p style="margin-top:20px;">
        <a href="dashboard.php">← Back to Dashboard</a>
    </p>

</main>

</body>
</html>
