<?php
// comments.php - simple comment system using the project's config.php
// Usage 1: include with $_species_slug variable pre-set
// Usage 2: embed via iframe: <iframe src="comments.php?species=Komodo"></iframe>

// When included directly, config.php is already loaded by the parent file.
// When accessed standalone (iframe), load it ourselves.
if (!isset($conn)) {
    require_once 'config.php';
}

// Helper: escape output
function e($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

// Accept species from pre-set variable (include mode) or GET param (iframe mode)
if (isset($_species_slug) && $_species_slug !== '') {
    $species = trim($_species_slug);
} elseif (isset($_GET['species']) && trim($_GET['species']) !== '') {
    $species = trim($_GET['species']);
} else {
    $species = '';
}

if ($species === '') {
    echo "<p>No species specified.</p>";
    if (!isset($_species_slug)) exit; // only exit if standalone
    return;
}

// Handle POST actions: add, edit, delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    if ($action === 'add') {
        if (!isset($_SESSION['user_id'])) {
            // require login
            header('Location: login.php');
            exit;
        }
        $user_id = $_SESSION['user_id'];
        $author = isset($_SESSION['nama_lengkap']) ? $_SESSION['nama_lengkap'] : (isset($_SESSION['username']) ? $_SESSION['username'] : 'User');
        $comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';
        if ($comment !== '') {
            $stmt = $conn->prepare("INSERT INTO comments (species_slug, user_id, author_name, comment_text, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->bind_param('siss', $species, $user_id, $author, $comment);
            $stmt->execute();
            $stmt->close();
        }
    } elseif ($action === 'edit') {
        // only admin can edit
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            echo "<p>Unauthorized.</p>";
            exit;
        }
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';
        if ($id && $comment !== '') {
            $stmt = $conn->prepare("UPDATE comments SET comment_text = ?, updated_at = NOW() WHERE id = ? AND species_slug = ?");
            $stmt->bind_param('sis', $comment, $id, $species);
            $stmt->execute();
            $stmt->close();
        }
    } elseif ($action === 'delete') {
        // only admin can delete
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            echo "<p>Unauthorized.</p>";
            exit;
        }
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if ($id) {
            $stmt = $conn->prepare("DELETE FROM comments WHERE id = ? AND species_slug = ?");
            $stmt->bind_param('is', $id, $species);
            $stmt->execute();
            $stmt->close();
        }
    }
    // After handling POST, redirect (PRG) back to the page the form was on:
    // the species detail page when included, or this page in iframe mode.
    $loc = $_SERVER['REQUEST_URI'] ?? ('comments.php?species=' . urlencode($species));
    if (headers_sent()) {
        // Output already started (e.g. comments.php included late on a page) —
        // fall back to a client-side redirect so PHP doesn't warn about
        // "headers already sent".
        echo '<script>location.replace(' . json_encode($loc) . ');</script>';
    } else {
        header('Location: ' . $loc);
    }
    exit;
}

// Does the optional avatar column exist? (works before/after profile_columns.sql)
$has_avatar_col = false;
$ac = $conn->query("SHOW COLUMNS FROM users LIKE 'foto_profil'");
if ($ac && $ac->num_rows > 0) { $has_avatar_col = true; }
$avatar_select = $has_avatar_col ? ", u.foto_profil" : "";

// Fetch comments for this species
$stmt = $conn->prepare("SELECT c.id, c.user_id, c.author_name, c.comment_text, c.created_at, c.updated_at, u.username $avatar_select FROM comments c LEFT JOIN users u ON c.user_id = u.id WHERE c.species_slug = ? ORDER BY c.created_at DESC");
$stmt->bind_param('s', $species);
$stmt->execute();
$res = $stmt->get_result();
$comments = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$DEFAULT_AVATAR = 'images/default_avatar.svg';

// Detect render mode: "include" (inline on a species page) vs "standalone" (iframe).
$standalone = !isset($_species_slug);
?>
<?php if ($standalone): ?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Komentar — <?php echo e($species); ?></title>
</head>
<body style="margin:8px; font-family:Arial, sans-serif;">
<?php endif; ?>

<div class="alnu-comments">
<style>
.alnu-comments{
  --ac-accent:#2f8f56; --ac-accent-dark:#256e43;
  --ac-ink:#0f172a; --ac-soft:#475569; --ac-muted:#6b7280;
  --ac-line:#e8ebe6; --ac-bg:#f6f8f5;
  font-family:'Poppins',system-ui,-apple-system,'Segoe UI',Roboto,Arial,sans-serif;
  color:var(--ac-ink); font-size:14px;
}
.alnu-comments .ac-title{font-size:18px;font-weight:700;margin:0 0 16px;color:var(--ac-ink);}

/* composer */
.alnu-comments .ac-composer{display:flex;gap:14px;margin:2px 0 28px;}
.alnu-comments .ac-avatar{width:44px;height:44px;border-radius:50%;object-fit:cover;background:#e8ebe6;flex-shrink:0;display:block;}
.alnu-comments .ac-composer-main{flex:1;min-width:0;}
.alnu-comments .ac-composer textarea{
  width:100%;min-height:92px;box-sizing:border-box;padding:12px 14px;
  border:1px solid var(--ac-line);border-radius:12px;background:#fbfcfb;
  font-family:inherit;font-size:14px;color:var(--ac-ink);line-height:1.6;resize:vertical;
  transition:border-color .15s, box-shadow .15s, background .15s;
}
.alnu-comments .ac-composer textarea::placeholder{color:#9aa3a0;}
.alnu-comments .ac-composer textarea:focus{outline:none;border-color:var(--ac-accent);background:#fff;box-shadow:0 0 0 3px rgba(47,143,86,.12);}
.alnu-comments .ac-composer-actions{display:flex;justify-content:flex-end;margin-top:10px;}

/* buttons */
.alnu-comments .ac-btn{
  display:inline-flex;align-items:center;justify-content:center;gap:8px;
  padding:10px 22px;border:none;border-radius:999px;cursor:pointer;
  background:var(--ac-accent);color:#fff;font-family:inherit;font-size:14px;font-weight:600;
  box-shadow:0 4px 12px rgba(47,143,86,.25);transition:background .15s, box-shadow .15s, transform .1s;
}
.alnu-comments .ac-btn:hover{background:var(--ac-accent-dark);box-shadow:0 6px 16px rgba(47,143,86,.32);}
.alnu-comments .ac-btn:active{transform:translateY(1px);}
.alnu-comments .ac-btn-sm{padding:7px 16px;font-size:13px;box-shadow:none;}
.alnu-comments .ac-btn-ghost{background:#eef1ed;color:var(--ac-soft);box-shadow:none;}
.alnu-comments .ac-btn-ghost:hover{background:#e3e7e1;color:var(--ac-ink);box-shadow:none;}

/* login note */
.alnu-comments .ac-login-note{
  background:var(--ac-bg);border:1px solid var(--ac-line);border-radius:12px;
  padding:14px 18px;margin:2px 0 28px;color:var(--ac-soft);font-size:14px;
}
.alnu-comments .ac-login-note a{color:var(--ac-accent);font-weight:600;text-decoration:none;}
.alnu-comments .ac-login-note a:hover{text-decoration:underline;}

/* count + empty */
.alnu-comments .ac-count{font-size:14px;font-weight:600;color:var(--ac-soft);margin:0 0 18px;padding-bottom:12px;border-bottom:1px solid var(--ac-line);}
.alnu-comments .ac-empty{text-align:center;padding:34px 16px;color:var(--ac-muted);font-size:14px;background:var(--ac-bg);border-radius:12px;}
.alnu-comments .ac-empty-emoji{display:block;font-size:30px;margin-bottom:8px;opacity:.75;}

/* list + items */
.alnu-comments .ac-list{display:flex;flex-direction:column;gap:18px;}
.alnu-comments .ac-item{display:flex;gap:14px;}
.alnu-comments .ac-item-main{flex:1;min-width:0;}
.alnu-comments .ac-card{
  background:#fff;border:1px solid var(--ac-line);border-radius:14px;
  padding:14px 16px;box-shadow:0 2px 8px rgba(15,23,42,.04);
}
.alnu-comments .ac-head{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px;}
.alnu-comments .ac-author{font-weight:600;font-size:14px;color:var(--ac-ink);text-decoration:none;}
.alnu-comments a.ac-author:hover{color:var(--ac-accent);text-decoration:underline;}
.alnu-comments .ac-dot{color:#cbd2cc;font-size:10px;}
.alnu-comments .ac-time{font-size:12px;color:var(--ac-muted);}
.alnu-comments .ac-edited{font-size:11px;color:#9aa3a0;font-style:italic;}
.alnu-comments .ac-text{line-height:1.65;color:#1f2937;font-size:14px;overflow-wrap:anywhere;}

/* admin tools */
.alnu-comments .ac-tools{margin-left:auto;display:flex;gap:6px;}
.alnu-comments .ac-tool{
  border:1px solid var(--ac-line);background:#fff;color:var(--ac-muted);
  font-family:inherit;font-size:12px;font-weight:500;padding:4px 11px;border-radius:8px;cursor:pointer;
  transition:background .15s, color .15s, border-color .15s;
}
.alnu-comments .ac-tool:hover{background:#f4f6f3;color:var(--ac-ink);}
.alnu-comments .ac-tool.ac-danger:hover{background:#fdeaea;color:#c62828;border-color:#f3c9c9;}
.alnu-comments .ac-edit-form{display:none;margin-top:12px;}
.alnu-comments .ac-edit-form.open{display:block;}
.alnu-comments .ac-edit-form textarea{
  width:100%;box-sizing:border-box;min-height:70px;padding:10px 12px;
  border:1px solid var(--ac-line);border-radius:10px;background:#fbfcfb;
  font-family:inherit;font-size:14px;color:var(--ac-ink);line-height:1.6;resize:vertical;
}
.alnu-comments .ac-edit-form textarea:focus{outline:none;border-color:var(--ac-accent);box-shadow:0 0 0 3px rgba(47,143,86,.12);}
.alnu-comments .ac-edit-actions{display:flex;gap:8px;margin-top:8px;}

@media (max-width:560px){
  .alnu-comments .ac-avatar{width:38px;height:38px;}
  .alnu-comments .ac-item{gap:10px;}
}
</style>

<?php
if (!function_exists('ac_format_date')) {
  function ac_format_date($dt) {
    if (!$dt) return '';
    $ts = strtotime($dt);
    if ($ts === false) return $dt;
    $bln = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
    return (int)date('j',$ts) . ' ' . $bln[(int)date('n',$ts)] . ' ' . date('Y',$ts) . ', ' . date('H:i',$ts);
  }
}
$ac_count     = count($comments);
$ac_is_admin  = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
$ac_my_avatar = $DEFAULT_AVATAR;
if (isset($_SESSION['user_id']) && function_exists('current_nav_avatar')) {
  $ac_my_avatar = current_nav_avatar($conn);
}
?>

<?php if ($standalone): ?>
  <h3 class="ac-title">Komentar — <?php echo e($species); ?></h3>
<?php endif; ?>

<?php if (isset($_SESSION['user_id'])): ?>
  <form method="post" class="ac-composer">
    <input type="hidden" name="action" value="add">
    <img class="ac-avatar" src="<?php echo e($ac_my_avatar); ?>" alt="">
    <div class="ac-composer-main">
      <textarea name="comment" placeholder="Tulis komentar Anda..." required></textarea>
      <div class="ac-composer-actions">
        <button type="submit" class="ac-btn">Kirim Komentar</button>
      </div>
    </div>
  </form>
<?php else: ?>
  <div class="ac-login-note">
    Silakan <a href="login.php" target="_top">masuk</a> untuk ikut berdiskusi dan menulis komentar.
  </div>
<?php endif; ?>

<?php if ($ac_count === 0): ?>
  <div class="ac-empty">
    <span class="ac-empty-emoji">&#128172;</span>
    Belum ada komentar. Jadilah yang pertama berkomentar!
  </div>
<?php else: ?>
  <div class="ac-count"><?php echo $ac_count; ?> Komentar</div>
  <div class="ac-list">
    <?php foreach ($comments as $c): ?>
      <?php
        $display_name = $c['author_name'] ?: ($c['username'] ?: 'Anon');
        $c_avatar = (!empty($c['foto_profil'])) ? $c['foto_profil'] : $DEFAULT_AVATAR;
        $c_id = (int)$c['id'];
      ?>
      <div class="ac-item">
        <?php if (!empty($c['user_id'])): ?>
          <a href="Profile.php?user=<?php echo (int)$c['user_id']; ?>" target="_top" title="Lihat profil <?php echo e($display_name); ?>">
            <img class="ac-avatar" src="<?php echo e($c_avatar); ?>" alt="">
          </a>
        <?php else: ?>
          <img class="ac-avatar" src="<?php echo e($DEFAULT_AVATAR); ?>" alt="">
        <?php endif; ?>

        <div class="ac-item-main">
          <div class="ac-card">
            <div class="ac-head">
              <?php if (!empty($c['user_id'])): ?>
                <a class="ac-author" href="Profile.php?user=<?php echo (int)$c['user_id']; ?>" target="_top"><?php echo e($display_name); ?></a>
              <?php else: ?>
                <span class="ac-author"><?php echo e($display_name); ?></span>
              <?php endif; ?>
              <span class="ac-dot">&bull;</span>
              <span class="ac-time"><?php echo e(ac_format_date($c['created_at'])); ?></span>
              <?php if (!empty($c['updated_at'])): ?>
                <span class="ac-edited">(diedit)</span>
              <?php endif; ?>

              <?php if ($ac_is_admin): ?>
                <div class="ac-tools">
                  <button type="button" class="ac-tool" onclick="acToggleEdit(<?php echo $c_id; ?>)">Edit</button>
                  <form method="post" style="display:inline;" onsubmit="return confirm('Hapus komentar ini?');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo $c_id; ?>">
                    <button type="submit" class="ac-tool ac-danger">Hapus</button>
                  </form>
                </div>
              <?php endif; ?>
            </div>

            <div class="ac-text"><?php echo nl2br(e($c['comment_text'])); ?></div>

            <?php if ($ac_is_admin): ?>
              <div class="ac-edit-form" id="ac-edit-<?php echo $c_id; ?>">
                <form method="post">
                  <input type="hidden" name="action" value="edit">
                  <input type="hidden" name="id" value="<?php echo $c_id; ?>">
                  <textarea name="comment"><?php echo e($c['comment_text']); ?></textarea>
                  <div class="ac-edit-actions">
                    <button type="submit" class="ac-btn ac-btn-sm">Simpan</button>
                    <button type="button" class="ac-btn ac-btn-sm ac-btn-ghost" onclick="acToggleEdit(<?php echo $c_id; ?>)">Batal</button>
                  </div>
                </form>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<script>
function acToggleEdit(id){
  var f = document.getElementById('ac-edit-' + id);
  if (f) f.classList.toggle('open');
}
</script>
</div>

<?php if ($standalone): ?>
</body>
</html>
<?php endif; ?>
