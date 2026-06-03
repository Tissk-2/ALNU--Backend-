<?php
// nav_avatar.php
// Resolves the current logged-in user's avatar URL for the nav bar.
// Safe to include on any page: it loads config only if needed, never
// errors if the user isn't logged in or the profile column is missing.

if (!isset($conn)) {
    require_once __DIR__ . '/config.php';
}

if (!function_exists('current_nav_avatar')) {
    function current_nav_avatar($conn) {
        $default = 'images/default_avatar.svg';

        if (!isset($_SESSION['user_id'])) {
            return $default;
        }

        // Only query the column if it exists (works before/after profile_columns.sql)
        static $has_col = null;
        if ($has_col === null) {
            $chk = $conn->query("SHOW COLUMNS FROM users LIKE 'foto_profil'");
            $has_col = ($chk && $chk->num_rows > 0);
        }
        if (!$has_col) {
            return $default;
        }

        $uid = (int)$_SESSION['user_id'];
        $stmt = $conn->prepare("SELECT foto_profil FROM users WHERE id = ?");
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($row && !empty($row['foto_profil'])) {
            return $row['foto_profil'];
        }
        return $default;
    }
}

// Expose a ready-to-use variable for templates that just want to echo it.
$NAV_AVATAR = current_nav_avatar($conn);
?>
