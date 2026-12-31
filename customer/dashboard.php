
<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isCustomer()) {
    redirect('login.php');
}

$customer_name = $_SESSION['user_name'] ?? 'Customer';
$customer_id = (int)$_SESSION['user_id'];

// Customer statistics
$totalBookings = 0;
$confirmedBookings = 0;
$completedBookings = 0;
$totalSpent = 0;

// Total bookings
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM bookings
     WHERE customer_id = ?"
);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$totalBookings = (int)$stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Confirmed bookings
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM bookings
     WHERE customer_id = ?
     AND status = 'confirmed'"
);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$confirmedBookings = (int)$stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Completed stays
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM bookings
     WHERE customer_id = ?
     AND status = 'checked_out'"
);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$completedBookings = (int)$stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Total amount actually paid
$stmt = $conn->prepare(
    "SELECT COALESCE(SUM(amount), 0) AS total
     FROM payments p
     INNER JOIN bookings b ON p.booking_id = b.id
     WHERE b.customer_id = ?"
);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$totalSpent = (float)$stmt->get_result()->fetch_assoc()['total'];
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Dashboard - SmartStay</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .dashboard {
            padding: 35px 0;
        }

        .welcome-text {
            color: #526579;
            margin-top: 10px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 20px;
            margin-top: 25px;
        }

        .stat-card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.07);
            border-left: 5px solid #176b87;
        }

        .stat-card h3 {
            color: #526579;
            font-size: 15px;
            margin-bottom: 12px;
        }

        .stat-card .number {
            font-size: 27px;
            font-weight: bold;
            color: #102a43;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 20px;
            margin-top: 25px;
        }

        .menu-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.07);
        }

        .menu-card p {
            margin: 15px 0;
            line-height: 1.7;
            color: #526579;
        }
    </style>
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

<div class="container dashboard">

    <h1>
        Welcome, <?php echo clean($customer_name); ?>!
    </h1>

    <p class="welcome-text">
        Manage your hotel reservations and explore available rooms.
    </p>

    <h2 style="margin-top:35px;">My Booking Overview</h2>

    <div class="stats-grid">

        <div class="stat-card">
            <h3>Total Bookings</h3>
            <div class="number"><?php echo $totalBookings; ?></div>
        </div>

        <div class="stat-card">
            <h3>Confirmed Bookings</h3>
            <div class="number"><?php echo $confirmedBookings; ?></div>
        </div>

        <div class="stat-card">
            <h3>Completed Stays</h3>
            <div class="number"><?php echo $completedBookings; ?></div>
        </div>

        <div class="stat-card">
            <h3>Total Amount Paid</h3>
            <div class="number">
                ₹<?php echo number_format($totalSpent, 2); ?>
            </div>
        </div>

    </div>

    <h2 style="margin-top:40px;">Quick Actions</h2>

    <div class="menu-grid">

        <div class="menu-card">
            <h2>Find a Room</h2>

            <p>
                Search available rooms according to your
                check-in date, check-out date and room type.
            </p>

            <a href="search.php" class="btn">
                Search Rooms
            </a>
        </div>

        <div class="menu-card">
            <h2>My Bookings</h2>

            <p>
                View reservation details, booking status
                and your booking history.
            </p>

            <a href="bookings.php" class="btn">
                View Bookings
            </a>
        </div>

        <div class="menu-card">
            <h2>My Account</h2>

            <p>
                You are logged in to your SmartStay customer account.
            </p>

            <a href="../logout.php" class="btn">
                Logout
            </a>
        </div>

    </div>

</div>

<footer style="background:#102a43; color:white; text-align:center; padding:20px;">
    © 2026 SmartStay Hotel Management System
</footer>

</body>
</html>
