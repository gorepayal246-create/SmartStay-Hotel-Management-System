
<?php

require_once 'config/app.php';

// Destroy the current login session
$_SESSION = [];

session_destroy();

// Redirect to homepage
header("Location: index.php");
exit();

?>
