
<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isAdmin()) {
    redirect('login.php');
}

// Fetch all registered customers
$result = $conn->query(
    "SELECT id, name, email, phone, created_at
     FROM customers
     ORDER BY id DESC"
);

$customers = [];

while ($row = $result->fetch_assoc()) {
    $customers[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers - SmartStay Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="container">

        <div class="logo">SmartStay Admin</div>

        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="rooms.php">Rooms</a>
            <a href="bookings.php">Bookings</a>
            <a href="../logout.php">Logout</a>
        </div>

    </div>
</nav>

<div class="container" style="padding:40px 0;">

    <h1 style="margin-bottom:10px;">Registered Customers</h1>

    <p style="margin-bottom:25px;">
        View customer information registered with SmartStay.
    </p>

    <div class="card">

        <?php if (count($customers) > 0): ?>

            <div style="overflow-x:auto;">

                <table width="100%" cellpadding="12"
                       cellspacing="0" style="border-collapse:collapse;">

                    <thead>
                        <tr style="background:#eaf0f6; text-align:left;">
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Registration Date</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($customers as $customer): ?>

                            <tr style="border-bottom:1px solid #ddd;">

                                <td><?php echo (int)$customer['id']; ?></td>

                                <td><?php echo clean($customer['name']); ?></td>

                                <td><?php echo clean($customer['email']); ?></td>

                                <td><?php echo clean($customer['phone']); ?></td>

                                <td><?php echo clean($customer['created_at']); ?></td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <p>No customers have registered yet.</p>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
