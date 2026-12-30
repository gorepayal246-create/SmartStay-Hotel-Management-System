
<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isAdmin()) {
    redirect('login.php');
}

$admin_name = $_SESSION['user_name'] ?? 'Admin';

// Get dashboard statistics
$totalRooms = 0;
$availableRooms = 0;
$totalCustomers = 0;
$totalBookings = 0;
$pendingBookings = 0;
$pendingPayments = 0;
$totalRevenue = 0;

// Total rooms
$result = $conn->query("SELECT COUNT(*) AS total FROM rooms");
if ($result) {
    $totalRooms = (int)$result->fetch_assoc()['total'];
}

// Available rooms
$result = $conn->query(
    "SELECT COUNT(*) AS total FROM rooms WHERE status = 'available'"
);
if ($result) {
    $availableRooms = (int)$result->fetch_assoc()['total'];
}

// Total customers
$result = $conn->query("SELECT COUNT(*) AS total FROM customers");
if ($result) {
    $totalCustomers = (int)$result->fetch_assoc()['total'];
}

// Total bookings
$result = $conn->query("SELECT COUNT(*) AS total FROM bookings");
if ($result) {
    $totalBookings = (int)$result->fetch_assoc()['total'];
}

// Pending bookings
$result = $conn->query(
    "SELECT COUNT(*) AS total
     FROM bookings
     WHERE status = 'confirmed'"
);
if ($result) {
    $pendingBookings = (int)$result->fetch_assoc()['total'];
}

// Pending online payments
$result = $conn->query(
    "SELECT COUNT(*) AS total
     FROM payments
     WHERE verification_status = 'pending'"
);
if ($result) {
    $pendingPayments = (int)$result->fetch_assoc()['total'];
}

// Total revenue from recorded payments
$result = $conn->query(
    "SELECT COALESCE(SUM(amount), 0) AS revenue FROM payments"
);
if ($result) {
    $totalRevenue = (float)$result->fetch_assoc()['revenue'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - SmartStay</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .dashboard {
            padding: 35px 0;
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
            font-size: 28px;
            font-weight: bold;
            color: #102a43;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .menu-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.07);
        }

        .menu-card p {
            margin: 15px 0;
            line-height: 1.6;
            color: #526579;
        }

        .dashboard-intro {
            color: #526579;
            margin-top: 8px;
        }
    </style>
</head>

<body>

<nav class="navbar">
    <div class="container">

        <div class="logo">SmartStay Admin</div>

        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="rooms.php">Manage Rooms</a>
            <a href="customers.php">Customers</a>
            <a href="bookings.php">Bookings</a>
            <a href="verify_payments.php">Verify Payments</a>
            <a href="../logout.php">Logout</a>
        </div>

    </div>
</nav>

<div class="container dashboard">

    <h1>
        Welcome, <?php echo clean($admin_name); ?>!
    </h1>

    <p class="dashboard-intro">
        Manage your hotel operations from one place.
    </p>

    <h2 style="margin-top:30px;">Hotel Overview</h2>

    <div class="stats-grid">

        <div class="stat-card">
            <h3>Total Rooms</h3>
            <div class="number"><?php echo $totalRooms; ?></div>
        </div>

        <div class="stat-card">
            <h3>Available Rooms</h3>
            <div class="number"><?php echo $availableRooms; ?></div>
        </div>

        <div class="stat-card">
            <h3>Registered Customers</h3>
            <div class="number"><?php echo $totalCustomers; ?></div>
        </div>

        <div class="stat-card">
            <h3>Total Bookings</h3>
            <div class="number"><?php echo $totalBookings; ?></div>
        </div>

        <div class="stat-card">
            <h3>Pending Bookings</h3>
            <div class="number"><?php echo $pendingBookings; ?></div>
        </div>

        <div class="stat-card">
            <h3>Pending Payments</h3>
            <div class="number"><?php echo $pendingPayments; ?></div>
        </div>

        <div class="stat-card">
            <h3>Total Revenue</h3>
            <div class="number">
                ₹<?php echo number_format($totalRevenue, 2); ?>
            </div>
        </div>

    </div>

    <h2 style="margin-top:40px;">Management Sections</h2>

    <div class="menu-grid">

        <div class="menu-card">
            <h2>Manage Rooms</h2>
            <p>
                Add new rooms, update room details and manage availability.
            </p>
            <a href="rooms.php" class="btn">Manage Rooms</a>
        </div>

        <div class="menu-card">
            <h2>Customers</h2>
            <p>
                View registered customers and their information.
            </p>
            <a href="customers.php" class="btn">View Customers</a>
        </div>

        <div class="menu-card">
            <h2>Bookings</h2>
            <p>
                Manage reservations, check-in, checkout and billing.
            </p>
            <a href="bookings.php" class="btn">Manage Bookings</a>
        </div>

        <div class="menu-card">
            <h2>Verify Payments</h2>
            <p>
                Check customer online payment transaction IDs
                and verify or reject pending payments.
            </p>
            <a href="verify_payments.php" class="btn">
                Verify Payments
            </a>
        </div>

    </div>

    <div class="card" style="margin-top:30px;">
        <h2>About SmartStay</h2>

        <p style="margin-top:15px; line-height:1.8;">
            SmartStay helps administrators manage hotel rooms,
            customer reservations, automatic room allocation,
            check-in, checkout, billing and payment operations.
        </p>
    </div>

</div>

<footer style="background:#102a43; color:white; text-align:center; padding:20px;">
    © 2026 SmartStay Hotel Management System
</footer>

</body>
</html>
