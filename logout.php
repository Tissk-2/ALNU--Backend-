<?php
require_once 'config.php';

// Clear the "remember me" token in the database and remove the cookie
if (isset($_SESSION['user_id'])) {
    $clear = $conn->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
    $clear->bind_param("i", $_SESSION['user_id']);
    $clear->execute();
    $clear->close();
}
if (isset($_COOKIE['remember_me'])) {
    setcookie('remember_me', '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// Destroy session
session_unset();
session_destroy();

// Redirect to landing page
header("Location: index.php");
exit();
?>