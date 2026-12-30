
<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isAdmin()) {
    redirect('login.php');
}

$error = "";
$success = "";

// Add a new room
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST['add_room'])) {

    $room_number = trim($_POST['room_number'] ?? '');
    $room_type = $_POST['room_type'] ?? '';
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);

    $allowed_types = ['Single', 'Double', 'Deluxe', 'Suite'];

    if ($room_number === "" ||
        !in_array($room_type, $allowed_types, true) ||
        $price === false || $price === null || $price <= 0) {

        $error = "Please enter valid room details.";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO rooms (room_number, room_type, price, status)
             VALUES (?, ?, ?, 'available')"
        );

        $stmt->bind_param("ssd", $room_number, $room_type, $price);

        if ($stmt->execute()) {
            $success = "Room added successfully.";
        } else {
            $error = "Unable to add room. Room number may already exist.";
        }

        $stmt->close();
    }
}

// Update an existing room
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST['update_room'])) {

    $room_id = filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);
    $room_number = trim($_POST['room_number'] ?? '');
    $room_type = $_POST['room_type'] ?? '';
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);

    $allowed_types = ['Single', 'Double', 'Deluxe', 'Suite'];

    if (!$room_id || $room_number === "" ||
        !in_array($room_type, $allowed_types, true) ||
        $price === false || $price === null || $price <= 0) {

        $error = "Please enter valid room details.";

    } else {

        $stmt = $conn->prepare(
            "UPDATE rooms
             SET room_number = ?, room_type = ?, price = ?
             WHERE id = ?"
        );

        $stmt->bind_param(
            "ssdi",
            $room_number,
            $room_type,
            $price,
            $room_id
        );

        if ($stmt->execute()) {
            $success = $stmt->affected_rows > 0
                ? "Room updated successfully."
                : "No changes were made.";
        } else {
            $error = "Unable to update room. Room number may already exist.";
        }

        $stmt->close();
    }
}

// Deactivate an existing room
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST['deactivate_room'])) {

    $room_id = filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);

    if ($room_id) {

        $stmt = $conn->prepare(
            "UPDATE rooms
             SET status = 'maintenance'
             WHERE id = ?
               AND NOT EXISTS (
                   SELECT 1 FROM bookings
                   WHERE bookings.room_id = rooms.id
                     AND bookings.status IN ('confirmed', 'checked_in')
                     AND bookings.check_out > CURDATE()
               )"
        );

        $stmt->bind_param("i", $room_id);
        $stmt->execute();

        $success = $stmt->affected_rows > 0
            ? "Room deactivated successfully."
            : "Room could not be deactivated. It may have an active booking.";

        $stmt->close();

    } else {
        $error = "Invalid room.";
    }
}

// Get all rooms
$result = $conn->query(
    "SELECT id, room_number, room_type, price, status
     FROM rooms
     ORDER BY room_number ASC"
);

$rooms = [];

while ($row = $result->fetch_assoc()) {
    $rooms[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rooms - SmartStay</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="container">
        <div class="logo">SmartStay Admin</div>

        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="customers.php">Customers</a>
            <a href="bookings.php">Bookings</a>
            <a href="../logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container" style="padding:40px 0;">

    <h1 style="margin-bottom:25px;">Room Management</h1>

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

    <div class="card" style="margin-bottom:30px;">

        <h2 style="margin-bottom:20px;">Add New Room</h2>

        <form method="POST">

            <label>Room Number</label>
            <input type="text" name="room_number" required>

            <label>Room Type</label>
            <select name="room_type" required>
                <option value="">Select Room Type</option>
                <option value="Single">Single</option>
                <option value="Double">Double</option>
                <option value="Deluxe">Deluxe</option>
                <option value="Suite">Suite</option>
            </select>

            <label>Price Per Night (₹)</label>
            <input type="number" name="price" min="1"
                   step="0.01" required>

            <button type="submit" name="add_room" class="btn">
                Add Room
            </button>

        </form>

    </div>

    <h2 style="margin-bottom:20px;">All Rooms</h2>

    <?php if (count($rooms) > 0): ?>

        <?php foreach ($rooms as $room): ?>

            <div class="card" style="margin-bottom:20px;">

                <form method="POST">

                    <input type="hidden" name="room_id"
                           value="<?php echo (int)$room['id']; ?>">

                    <label>Room Number</label>
                    <input type="text" name="room_number"
                           value="<?php echo clean($room['room_number']); ?>"
                           required>

                    <label>Room Type</label>
                    <select name="room_type" required>

                        <?php foreach (['Single', 'Double', 'Deluxe', 'Suite'] as $type): ?>

                            <option value="<?php echo $type; ?>"
                                <?php echo $room['room_type'] === $type ? 'selected' : ''; ?>>
                                <?php echo $type; ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <label>Price Per Night (₹)</label>
                    <input type="number" name="price"
                           value="<?php echo clean($room['price']); ?>"
                           min="1" step="0.01" required>

                    <p style="margin-bottom:15px;">
                        Status:
                        <strong><?php echo ucfirst(clean($room['status'])); ?></strong>
                    </p>

                    <button type="submit" name="update_room" class="btn">
                        Update Room
                    </button>

                    <?php if ($room['status'] === 'available'): ?>

                        <button type="submit" name="deactivate_room"
                                class="btn"
                                style="background:#c0392b; margin-left:8px;"
                                onclick="return confirm('Deactivate this room?');">
                            Deactivate
                        </button>

                    <?php endif; ?>

                </form>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="card">
            No rooms have been added yet.
        </div>

    <?php endif; ?>

</div>

</body>
</html>
