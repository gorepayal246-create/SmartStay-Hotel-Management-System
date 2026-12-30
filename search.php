
<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isCustomer()) {
    redirect('login.php');
}

$error = "";
$rooms = [];

if ($_SERVER["REQUEST_METHOD"] === "GET" && isset($_GET['search'])) {

    $check_in = $_GET['check_in'] ?? '';
    $check_out = $_GET['check_out'] ?? '';
    $room_type = $_GET['room_type'] ?? '';

    if ($check_in === "" || $check_out === "" || $room_type === "") {

        $error = "Please fill in all search fields.";

    } elseif (
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $check_in) ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $check_out) ||
        !checkdate((int)substr($check_in, 5, 2), (int)substr($check_in, 8, 2), (int)substr($check_in, 0, 4)) ||
        !checkdate((int)substr($check_out, 5, 2), (int)substr($check_out, 8, 2), (int)substr($check_out, 0, 4))
    ) {

        $error = "Please enter valid dates.";

    } elseif ($check_in < date('Y-m-d')) {

        $error = "Check-in date cannot be in the past.";

    } elseif ($check_out <= $check_in) {

        $error = "Check-out must be after check-in.";

    } else {

        $stmt = $conn->prepare("
            SELECT r.id, r.room_number, r.room_type, r.price
            FROM rooms r
            WHERE r.room_type = ?
              AND r.status = 'available'
              AND NOT EXISTS (
                  SELECT 1
                  FROM bookings b
                  WHERE b.room_id = r.id
                    AND b.status IN ('confirmed', 'checked_in')
                    AND b.check_in < ?
                    AND b.check_out > ?
              )
            ORDER BY r.price ASC
        ");

        $stmt->bind_param("sss", $room_type, $check_out, $check_in);
        $stmt->execute();

        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $rooms[] = $row;
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Rooms - SmartStay</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="container">
        <div class="logo">SmartStay</div>

        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="bookings.php">My Bookings</a>
            <a href="../logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container" style="max-width:850px; padding:40px 0;">

    <div class="card">

        <h2 style="margin-bottom:10px;">Find Your Room</h2>

        <p style="margin-bottom:25px;">
            Enter your stay details to find available rooms.
        </p>

        <?php if ($error !== ""): ?>
            <p style="color:red; margin-bottom:15px;">
                <?php echo clean($error); ?>
            </p>
        <?php endif; ?>

        <form method="GET">

            <input type="hidden" name="search" value="1">

            <label>Check-in Date</label>
            <input type="date" name="check_in"
                   min="<?php echo date('Y-m-d'); ?>"
                   value="<?php echo clean($_GET['check_in'] ?? ''); ?>"
                   required>

            <label>Check-out Date</label>
            <input type="date" name="check_out"
                   min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                   value="<?php echo clean($_GET['check_out'] ?? ''); ?>"
                   required>

            <label>Room Type</label>
            <select name="room_type" required>
                <option value="">Select Room Type</option>

                <?php
                $types = ['Single', 'Double', 'Deluxe', 'Suite'];

                foreach ($types as $type):
                ?>
                    <option value="<?php echo clean($type); ?>"
                        <?php echo (($_GET['room_type'] ?? '') === $type) ? 'selected' : ''; ?>>
                        <?php echo clean($type); ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <button type="submit" class="btn">
                Search Availability
            </button>

        </form>

    </div>

    <?php if (isset($_GET['search']) && $error === ""): ?>

        <div style="margin-top:30px;">

            <h2 style="margin-bottom:20px;">Available Rooms</h2>

            <?php if (count($rooms) > 0): ?>

                <?php foreach ($rooms as $room): ?>

                    <div class="card" style="margin-bottom:15px;">

                        <h3>Room <?php echo clean($room['room_number']); ?></h3>

                        <p style="margin:10px 0;">
                            Type: <?php echo clean($room['room_type']); ?>
                        </p>

                        <p style="margin-bottom:15px;">
                            Price: ₹<?php echo number_format((float)$room['price'], 2); ?> per night
                        </p>

                        <form method="POST" action="book.php">
                            <input type="hidden" name="csrf_token"
                                   value="<?php echo clean(csrfToken()); ?>">
                                   
                            <input type="hidden" name="room_id"
                                   value="<?php echo (int)$room['id']; ?>">

                            <input type="hidden" name="check_in"
                                   value="<?php echo clean($check_in); ?>">

                            <input type="hidden" name="check_out"
                                   value="<?php echo clean($check_out); ?>">

                            <button type="submit" class="btn">
                                Book This Room
                            </button>
                        </form>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="card">
                    <p>No available rooms found for your selected dates.</p>
                    <p style="margin-top:10px;">
                        Please try different dates or another room type.
                    </p>
                </div>

            <?php endif; ?>

        </div>

    <?php endif; ?>

</div>

</body>
</html>
