<?php
// like_handler.php — toggle / report likes for the logged-in user.
// Returns JSON. Used by the like button on species detail pages.

require_once 'config.php';
require_once 'species_meta.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['ok' => false, 'error' => 'not_logged_in']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$action  = $_POST['action'] ?? $_GET['action'] ?? 'status';
$slug    = trim($_POST['slug'] ?? $_GET['slug'] ?? '');

if ($slug === '') {
    echo json_encode(['ok' => false, 'error' => 'no_slug']);
    exit;
}

// Count total likes for this species (any user)
function like_count($conn, $slug) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM likes WHERE species_slug = ?");
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int)$row['c'];
}

// Has the current user liked it?
function user_liked($conn, $user_id, $slug) {
    $stmt = $conn->prepare("SELECT id FROM likes WHERE user_id = ? AND species_slug = ?");
    $stmt->bind_param('is', $user_id, $slug);
    $stmt->execute();
    $liked = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $liked;
}

if ($action === 'toggle') {
    if (user_liked($conn, $user_id, $slug)) {
        // Unlike
        $stmt = $conn->prepare("DELETE FROM likes WHERE user_id = ? AND species_slug = ?");
        $stmt->bind_param('is', $user_id, $slug);
        $stmt->execute();
        $stmt->close();
        $liked = false;
    } else {
        // Like — store denormalized meta so the profile can render a card
        $meta = get_species_meta($slug);
        $stmt = $conn->prepare("INSERT INTO likes (user_id, species_slug, species_name, species_type, species_img, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param('issss', $user_id, $slug, $meta['name'], $meta['type'], $meta['img']);
        $stmt->execute();
        $stmt->close();
        $liked = true;
    }
    echo json_encode(['ok' => true, 'liked' => $liked, 'count' => like_count($conn, $slug)]);
    exit;
}

// Default: status
echo json_encode([
    'ok'    => true,
    'liked' => user_liked($conn, $user_id, $slug),
    'count' => like_count($conn, $slug),
]);
exit;
