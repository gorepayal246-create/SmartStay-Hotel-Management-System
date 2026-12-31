<?php

define('APP_NAME', 'Smart Hotel Management System');
define('BASE_URL', 'http://localhost/SmartHotelManagement/');

// Session lifetime: 8 hours
$lifetime = 8 * 60 * 60;

ini_set('session.gc_maxlifetime', $lifetime);

session_set_cookie_params([
    'lifetime' => $lifetime,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax'
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

?>