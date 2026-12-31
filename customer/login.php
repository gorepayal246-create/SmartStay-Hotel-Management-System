
<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === "" || $password === "") {

        $error = "Please enter your email and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT id, name, email, password
             FROM customers
             WHERE email = ?"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $customer = $result->fetch_assoc();

            if (password_verify($password, $customer['password'])) {

                session_regenerate_id(true);

                $_SESSION['user_id'] = $customer['id'];
                $_SESSION['user_name'] = $customer['name'];
                $_SESSION['role'] = 'customer';

                $stmt->close();

                redirect('dashboard.php');

            } else {
                $error = "Incorrect email or password.";
            }

        } else {
            $error = "Incorrect email or password.";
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
    <title>Customer Login - SmartStay</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="container">
        <div class="logo">SmartStay</div>

        <div>
            <a href="../index.php">Home</a>
            <a href="register.php">Register</a>
        </div>
    </div>
</nav>

<div class="container" style="max-width: 450px; padding: 60px 0;">

    <div class="card">

        <h2 style="text-align:center; margin-bottom:10px;">
            Customer Login
        </h2>

        <p style="text-align:center; margin-bottom:25px;">
            Login to manage your hotel bookings.
        </p>

        <?php if ($error !== ""): ?>
            <p style="color:red; margin-bottom:15px;">
                <?php echo clean($error); ?>
            </p>
        <?php endif; ?>

        <form method="POST">

            <label>Email Address</label>
            <input type="email" name="email" required>

            <label>Password</label>
            <input type="password" name="password" required>

            <button type="submit" class="btn" style="width:100%;">
                Login
            </button>

        </form>

        <p style="text-align:center; margin-top:20px;">
            Don't have an account?
            <a href="register.php">Register here</a>
        </p>

    </div>

</div>

</body>
</html>
