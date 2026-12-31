
<?php
require_once 'config/app.php';
require_once 'includes/functions.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="container">
        <div class="logo">SmartStay</div>

        <div>
            <a href="index.php">Home</a>
            <a href="customer/login.php">Customer Login</a>
            <a href="admin/login.php">Admin Login</a>
        </div>
    </div>
</nav>

<section class="container" style="padding: 80px 0;">

    <div class="card" style="text-align: center; padding: 60px 30px;">

        <h1 style="font-size: 38px; margin-bottom: 20px;">
            Welcome to SmartStay Hotel
        </h1>

        <p style="font-size: 17px; line-height: 1.7; margin-bottom: 30px;">
            Experience comfortable stays with smart room booking,
            automated room allocation and easy billing.
        </p>

        <a href="customer/register.php" class="btn">
            Book Your Stay
        </a>

        <a href="customer/login.php" class="btn">
            Customer Login
        </a>

    </div>

</section>

<section class="container" style="padding-bottom: 60px;">

    <h2 style="text-align: center; margin-bottom: 30px;">
        Our Services
    </h2>

    <div style="display: flex; gap: 20px; flex-wrap: wrap;">

        <div class="card" style="flex: 1; min-width: 220px;">
            <h3>Easy Booking</h3>
            <p style="margin-top: 12px;">
                Search and book rooms according to your requirements.
            </p>
        </div>

        <div class="card" style="flex: 1; min-width: 220px;">
            <h3>Smart Allocation</h3>
            <p style="margin-top: 12px;">
                Rooms are automatically allocated based on availability.
            </p>
        </div>

        <div class="card" style="flex: 1; min-width: 220px;">
            <h3>Easy Billing</h3>
            <p style="margin-top: 12px;">
                Generate bills and record payments during checkout.
            </p>
        </div>

    </div>

</section>

<footer style="background: #102a43; color: white; text-align: center; padding: 20px;">
    <p>© 2026 SmartStay Hotel Management System</p>
</footer>

</body>
</html>
