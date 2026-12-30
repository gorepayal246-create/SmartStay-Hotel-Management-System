
<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($name === "" || $email === "" || $phone === "" ||
        $password === "" || $confirm_password === "") {

        $error = "Please fill in all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif (strlen($password) < 8) {

        $error = "Password must contain at least 8 characters.";

    } elseif ($password !== $confirm_password) {

        $error = "Passwords do not match.";

    } else {

        $check = $conn->prepare("SELECT id FROM customers WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $error = "This email is already registered.";

        } else {

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO customers (name, email, phone, password)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssss",
                $name,
                $email,
                $phone,
                $hashed_password
            );

            if ($stmt->execute()) {
                $success = "Registration successful! You can now log in.";
            } else {
                $error = "Registration failed. Please try again.";
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Registration - SmartStay</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="container">
        <div class="logo">SmartStay</div>
        <div>
            <a href="../index.php">Home</a>
            <a href="login.php">Login</a>
        </div>
    </div>
</nav>

<div class="container" style="max-width: 550px; padding: 50px 0;">

    <div class="card">

        <h2 style="text-align:center; margin-bottom:10px;">
            Create Your Account
        </h2>

        <p style="text-align:center; margin-bottom:25px;">
            Register to book your comfortable stay.
        </p>

        <?php if ($error !== ""): ?>
            <p style="color:red; margin-bottom:15px;">
                <?php echo clean($error); ?>
            </p>
        <?php endif; ?>

        <?php if ($success !== ""): ?>
            <p style="color:green; margin-bottom:15px;">
                <?php echo clean($success); ?>
            </p>
        <?php endif; ?>

        <form method="POST">

            <label>Full Name</label>
            <input type="text" name="name" required>

            <label>Email Address</label>
            <input type="email" name="email" required>

            <label>Phone Number</label>
            <input type="tel" name="phone" required>

            <label>Password</label>
            <input type="password" name="password" minlength="8" required>

            <label>Confirm Password</label>
            <input type="password" name="confirm_password" minlength="8" required>

            <button type="submit" class="btn" style="width:100%;">
                Register
            </button>

        </form>

        <p style="text-align:center; margin-top:20px;">
            Already have an account?
            <a href="login.php">Login here</a>
        </p>

    </div>

</div>

</body>
</html>
