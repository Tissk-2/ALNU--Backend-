<?php
/**
 * quiz_api.php — JSON backend for the Flora & Fauna quiz (kuis.php).
 *
 * Questions are generated from the live `flora`/`fauna` tables, so the quiz
 * grows automatically as the admin adds species. Crucially, the correct
 * answers are kept in $_SESSION and validated server-side — they are never
 * sent to the browser, so the quiz can't be cheated from the page source.
 *
 * Actions (POST unless noted):
 *   start       kategori=flora|fauna|campuran, jumlah=5|10|15  -> question set (no answers)
 *   answer      index, choice                                  -> correct? + the right answer + a fact
 *   finish                                                     -> final score (saved if logged in) + leaderboard
 *   leaderboard (GET)                                          -> top scores
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/quiz_schema.php';
alnu_ensure_quiz_table($conn);

header('Content-Type: application/json; charset=utf-8');

/* ----------------------------- helpers ----------------------------- */

function jexit($arr) { echo json_encode($arr); exit; }

/** Load candidate species for a category. */
function quiz_load_species($conn, $kategori) {
    $tables = $kategori === 'flora' ? ['flora']
            : ($kategori === 'fauna' ? ['fauna'] : ['flora', 'fauna']);
    $rows = [];
    foreach ($tables as $t) {
        $res = $conn->query(
            "SELECT id, nama_lokal, nama_latin, status_konservasi, habitat,
                    gambar_utama, deskripsi_singkat, detail_link
             FROM `$t` WHERE nama_lokal <> ''"
        );
        if ($res) {
            while ($r = $res->fetch_assoc()) { $r['jenis'] = $t; $rows[] = $r; }
        }
    }
    return $rows;
}

/** Up to $n distinct values of $field drawn from $pool, excluding $correct. */
function quiz_distractors($pool, $field, $correct, $n) {
    $vals = [];
    foreach ($pool as $r) {
        $v = trim((string)($r[$field] ?? ''));
        if ($v !== '' && strcasecmp($v, (string)$correct) !== 0) $vals[$v] = true;
    }
    $vals = array_keys($vals);
    shuffle($vals);
    return array_slice($vals, 0, $n);
}

/** Build one question (with the correct answer) for a target species. */
function quiz_make_question($sp, $pool) {
    $kind  = $sp['jenis'] === 'flora' ? 'Tumbuhan' : 'Hewan';

    $types = ['status', 'habitat', 'latin'];
    if (!empty($sp['gambar_utama'])) $types[] = 'image_name';
    $type = $types[array_rand($types)];

    $image = '';
    if ($type === 'image_name') {
        $correct = $sp['nama_lokal'];
        $opts    = quiz_distractors($pool, 'nama_lokal', $correct, 3);
        $prompt  = "$kind apakah yang ada pada gambar ini?";
        $image   = $sp['gambar_utama'];
    } elseif ($type === 'status') {
        $correct = $sp['status_konservasi'] ?: 'Aman';
        $all     = ['Aman', 'Rentan', 'Terancam', 'Kritis'];
        $opts    = array_values(array_filter($all, function ($v) use ($correct) {
                       return strcasecmp($v, $correct) !== 0;
                   }));
        shuffle($opts);
        $opts    = array_slice($opts, 0, 3);
        $prompt  = "Apa status konservasi dari {$sp['nama_lokal']}?";
    } elseif ($type === 'habitat') {
        $correct = $sp['habitat'] ?: '—';
        $opts    = quiz_distractors($pool, 'habitat', $correct, 3);
        $prompt  = "Di manakah habitat utama {$sp['nama_lokal']}?";
    } else { // latin
        $correct = $sp['nama_latin'];
        $opts    = quiz_distractors($pool, 'nama_latin', $correct, 3);
        $prompt  = "Apa nama ilmiah (latin) dari {$sp['nama_lokal']}?";
    }

    $options = $opts;
    $options[] = $correct;
    shuffle($options);
    $correctIdx = array_search($correct, $options, true);

    $fact = trim((string)$sp['deskripsi_singkat']);
    if (function_exists('mb_strlen') && mb_strlen($fact) > 170) {
        $fact = mb_substr($fact, 0, 167) . '…';
    }

    return [
        'type'       => $type,
        'prompt'     => $prompt,
        'image'      => $image,
        'options'    => array_values($options),
        'correct'    => (int)$correctIdx,
        'answerText' => (string)$correct,
        'species'    => $sp['nama_lokal'],
        'latin'      => $sp['nama_latin'],
        'fact'       => $fact,
        'link'       => $sp['detail_link'] ?: ('detail.php?type=' . $sp['jenis'] . '&id=' . (int)$sp['id']),
    ];
}

/** Top 10 attempts for the leaderboard. */
function quiz_leaderboard($conn) {
    $out = [];
    try {
        // One row per user — their single best attempt (best %, then best
        // score, then earliest). The correlated subquery picks each user's
        // top attempt id, so a user can't fill the board with repeats.
        $res = $conn->query(
            "SELECT username, kategori, skor, total, persen, created_at
             FROM quiz_scores qs
             WHERE id = (
                 SELECT q2.id FROM quiz_scores q2
                 WHERE q2.user_id = qs.user_id
                 ORDER BY q2.persen DESC, q2.skor DESC, q2.created_at ASC
                 LIMIT 1
             )
             ORDER BY persen DESC, skor DESC, created_at ASC
             LIMIT 10"
        );
        if ($res) { while ($r = $res->fetch_assoc()) { $out[] = $r; } }
    } catch (Throwable $e) {}
    return $out;
}

/* ----------------------------- actions ----------------------------- */

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'start') {
    $kategori = strtolower(trim($_POST['kategori'] ?? 'campuran'));
    if (!in_array($kategori, ['flora', 'fauna', 'campuran'], true)) $kategori = 'campuran';
    $jumlah = (int)($_POST['jumlah'] ?? 10);
    if (!in_array($jumlah, [5, 10, 15], true)) $jumlah = 10;

    $pool = quiz_load_species($conn, $kategori);
    if (count($pool) < 4) {
        jexit(['ok' => false, 'error' => 'not_enough_data',
               'message' => 'Belum cukup data spesies untuk membuat kuis (butuh minimal 4).']);
    }

    // Pick target species — unique while we can, then allow repeats to fill.
    $targets = $pool;
    shuffle($targets);
    if (count($targets) >= $jumlah) {
        $targets = array_slice($targets, 0, $jumlah);
    } else {
        while (count($targets) < $jumlah) { $targets[] = $pool[array_rand($pool)]; }
    }

    $full = [];
    foreach ($targets as $sp) { $full[] = quiz_make_question($sp, $pool); }

    // Truth stays on the server.
    $_SESSION['quiz'] = [
        'kategori' => $kategori,
        'total'    => count($full),
        'full'     => $full,
        'answers'  => [],
        'started'  => time(),
    ];

    // Client copy: prompt + options only, NO correct index / answer / fact.
    $client = [];
    foreach ($full as $i => $q) {
        $client[] = [
            'index'   => $i,
            'type'    => $q['type'],
            'prompt'  => $q['prompt'],
            'image'   => $q['image'],
            'options' => $q['options'],
        ];
    }
    jexit(['ok' => true, 'kategori' => $kategori, 'total' => count($full), 'questions' => $client]);
}

if ($action === 'answer') {
    if (empty($_SESSION['quiz'])) jexit(['ok' => false, 'error' => 'no_quiz']);
    $i      = (int)($_POST['index'] ?? -1);
    $choice = (int)($_POST['choice'] ?? -1);
    $q = $_SESSION['quiz']['full'][$i] ?? null;
    if (!$q) jexit(['ok' => false, 'error' => 'bad_index']);

    $_SESSION['quiz']['answers'][$i] = $choice;

    jexit([
        'ok'           => true,
        'correct'      => ($choice === (int)$q['correct']),
        'correctIndex' => (int)$q['correct'],
        'answerText'   => $q['answerText'],
        'species'      => $q['species'],
        'latin'        => $q['latin'],
        'fact'         => $q['fact'],
        'link'         => $q['link'],
    ]);
}

if ($action === 'finish') {
    if (empty($_SESSION['quiz'])) jexit(['ok' => false, 'error' => 'no_quiz']);
    $quiz  = $_SESSION['quiz'];
    $total = (int)$quiz['total'];

    $skor = 0;
    foreach ($quiz['full'] as $i => $q) {
        if (isset($quiz['answers'][$i]) && (int)$quiz['answers'][$i] === (int)$q['correct']) $skor++;
    }
    $persen   = $total > 0 ? (int)round($skor * 100 / $total) : 0;
    $kategori = $quiz['kategori'];

    $saved = false;
    if (isset($_SESSION['user_id'])) {
        $uid   = (int)$_SESSION['user_id'];
        $uname = $_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'User');
        $stmt  = $conn->prepare(
            "INSERT INTO quiz_scores (user_id, username, kategori, skor, total, persen)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        if ($stmt) {
            $stmt->bind_param('issiii', $uid, $uname, $kategori, $skor, $total, $persen);
            $saved = $stmt->execute();
            $stmt->close();
        }
    }

    unset($_SESSION['quiz']); // single-use; replay needs a fresh start

    jexit([
        'ok'          => true,
        'skor'        => $skor,
        'total'       => $total,
        'persen'      => $persen,
        'saved'       => $saved,
        'logged_in'   => isset($_SESSION['user_id']),
        'leaderboard' => quiz_leaderboard($conn),
    ]);
}

if ($action === 'leaderboard') {
    jexit(['ok' => true, 'leaderboard' => quiz_leaderboard($conn)]);
}

jexit(['ok' => false, 'error' => 'unknown_action']);
