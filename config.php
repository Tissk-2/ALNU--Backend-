<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // default XAMPP username
define('DB_PASS', '');           // default XAMPP password (empty)
define('DB_NAME', 'pjbl_db');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

// Set charset to UTF-8
$conn->set_charset("utf8");

// Start session if not already started. The !headers_sent() guard prevents a
// "headers already sent" warning if a page accidentally outputs HTML before
// including config.php (the session simply won't start in that case).
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

// Auto-login from the "remember me" cookie when there is no active session.
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_me'])) {
    // Cookie format is "id:token"
    $rm_parts = explode(':', $_COOKIE['remember_me'], 2);
    if (count($rm_parts) === 2) {
        $rm_id         = (int) $rm_parts[0];
        $rm_token_hash = hash('sha256', $rm_parts[1]);

        $rm_stmt = $conn->prepare("SELECT id, nama_lengkap, username, role, remember_token, status FROM users WHERE id = ?");
        $rm_stmt->bind_param("i", $rm_id);
        $rm_stmt->execute();
        $rm_user = $rm_stmt->get_result()->fetch_assoc();
        $rm_stmt->close();

        // Validate the token (constant-time) and make sure the account is active
        if ($rm_user
            && $rm_user['status'] === 'aktif'
            && !empty($rm_user['remember_token'])
            && hash_equals($rm_user['remember_token'], $rm_token_hash)) {
            $_SESSION['user_id']      = $rm_user['id'];
            $_SESSION['nama_lengkap'] = $rm_user['nama_lengkap'];
            $_SESSION['username']     = $rm_user['username'];
            $_SESSION['role']         = $rm_user['role'];
        } elseif (!headers_sent()) {
            // Invalid or stale cookie — remove it
            setcookie('remember_me', '', [
                'expires'  => time() - 3600,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }
}
?>