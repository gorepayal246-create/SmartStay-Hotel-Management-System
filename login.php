
<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$error = "";

if (isAdmin()) {
    redirect('dashboard.php');
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === "" || $password === "") {

        $error = "Please enter email and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT id, name, email, password
             FROM admins
             WHERE email = ?"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $admin = $result->fetch_assoc();

            if (password_verify($password, $admin['password'])) {

                session_regenerate_id(true);

                $_SESSION['user_id'] = $admin['id'];
                $_SESSION['user_name'] = $admin['name'];
                $_SESSION['role'] = 'admin';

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
    <title>Admin Login - SmartStay</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="container">
        <div class="logo">SmartStay Admin</div>
        <a href="../index.php">Home</a>
    </div>
</nav>

<div class="container" style="max-width:450px; padding:60px 0;">

    <div class="card">

        <h2 style="text-align:center; margin-bottom:10px;">
            Admin Login
        </h2>

        <p style="text-align:center; margin-bottom:25px;">
            Login to manage hotel operations.
        </p>

        <?php if ($error !== ""): ?>
            <p style="color:red; margin-bottom:15px;">
                <?php echo clean($error); ?>
            </p>
        <?php endif; ?>

        <form method="POST">

            <label>Admin Email</label>
            <input type="email" name="email" required>

            <label>Password</label>
            <input type="password" name="password" required>

            <button type="submit" class="btn" style="width:100%;">
                Login as Admin
            </button>

        </form>

    </div>

</div>

</body>
</html>
