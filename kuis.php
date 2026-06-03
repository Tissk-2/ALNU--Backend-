<?php require_once __DIR__ . '/config.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kuis | Alam Nusantara</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Variabel Warna — sama seperti halaman Flora/Fauna */
        :root{
            --color-primary-dark:#283228;   /* Hijau Tua / Navbar / Footer */
            --color-primary-accent:#4CAF50;  /* Hijau Aksen / Tombol */
            --color-link-hover:#8BC34A;
            --accent:#2f8f56;
        }
        *{ margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }
        body{ font-family:"Poppins",system-ui,-apple-system,"Segoe UI",Roboto,Arial; -webkit-font-smoothing:antialiased; -moz-osx-font-smoothing:grayscale; }

        /* warna util (sama seperti Flora.php) */
        .bg-primary-dark{ background-color:var(--color-primary-dark); }
        .text-primary-dark{ color:var(--color-primary-dark); }
        .text-primary-accent{ color:var(--color-primary-accent); }
        .bg-primary-accent{ background-color:var(--color-primary-accent); }

        /* === KARTU (mengikuti gaya .flora-card) === */
        .quiz-card{
            background:#fff; border:1px solid #e0e0e0; border-radius:16px;
            box-shadow:0 10px 24px rgba(0,0,0,.08); padding:32px;
        }

        /* === TOMBOL (mengikuti .btn-detail / .login-btn) === */
        .btn-primary{
            background-color:var(--color-primary-accent); color:#fff; border:0;
            padding:12px 28px; border-radius:999px; font-weight:600; font-size:15px;
            cursor:pointer; display:inline-flex; align-items:center; gap:8px;
            transition:background-color .3s ease, transform .2s ease;
        }
        .btn-primary:hover{ background-color:#5cb85c; transform:translateY(-2px); }
        .btn-ghost{
            background:#eef2ec; color:var(--color-primary-dark); border:0;
            padding:11px 24px; border-radius:999px; font-weight:600; cursor:pointer; text-decoration:none;
            display:inline-flex; align-items:center;
        }
        .btn-ghost:hover{ background:#e2e8df; }

        /* === PILIHAN KATEGORI / JUMLAH (chips) === */
        .group-label{ font-size:.75rem; font-weight:700; text-transform:uppercase; letter-spacing:.1em; color:#6b7280; margin:22px 0 10px; }
        .chips{ display:flex; gap:10px; flex-wrap:wrap; }
        .chip{ padding:10px 18px; border:2px solid #e0e0e0; border-radius:999px; background:#fff; cursor:pointer; font-weight:600; color:#475569; transition:.15s; }
        .chip:hover{ border-color:var(--accent); }
        .chip.active{ border-color:var(--accent); background:var(--accent); color:#fff; }

        /* === KUIS === */
        .qbar{ display:flex; align-items:center; justify-content:space-between; margin-bottom:12px; font-weight:600; color:#6b7280; font-size:.92rem; }
        .pbar{ height:9px; background:#e5e7eb; border-radius:99px; overflow:hidden; margin-bottom:22px; }
        .pbar>i{ display:block; height:100%; width:0; background:linear-gradient(90deg,var(--color-primary-accent),var(--accent)); transition:width .35s ease; }
        .q-image{ width:100%; max-width:340px; height:220px; object-fit:cover; border-radius:14px; display:block; margin:0 auto 18px; box-shadow:0 10px 24px -14px rgba(15,23,42,.5); }
        .q-prompt{ font-size:1.3rem; font-weight:700; color:#283228; margin-bottom:18px; text-align:center; }

        .opts{ display:grid; grid-template-columns:1fr 1fr; gap:12px; }
        @media (max-width:560px){ .opts{ grid-template-columns:1fr; } }
        .opt{ display:flex; gap:12px; align-items:center; padding:14px 16px; border:2px solid #e0e0e0; border-radius:14px; background:#fff; cursor:pointer; text-align:left; font-size:15px; color:#283228; transition:.15s; width:100%; }
        .opt:hover:not(:disabled){ border-color:var(--accent); background:#f3faf5; }
        .opt:disabled{ cursor:default; }
        .opt .lab{ width:30px; height:30px; border-radius:50%; background:#eef2ec; color:var(--accent); font-weight:700; display:grid; place-items:center; flex-shrink:0; }
        .opt.correct{ border-color:#3f9d57; background:#e9f7ee; }
        .opt.correct .lab{ background:#3f9d57; color:#fff; }
        .opt.wrong{ border-color:#d9534f; background:#fdecea; }
        .opt.wrong .lab{ background:#d9534f; color:#fff; }

        .feedback{ margin-top:20px; padding:16px 18px; border-radius:14px; display:none; }
        .feedback.show{ display:block; }
        .feedback.good{ background:#e9f7ee; border:1px solid #bfe3cb; }
        .feedback.bad{ background:#fdecea; border:1px solid #f5c6c2; }
        .feedback .fb-head{ font-weight:700; margin-bottom:4px; }
        .feedback .fb-fact{ font-size:.92rem; color:#374151; line-height:1.5; }
        .feedback .fb-fact a{ color:var(--accent); font-weight:600; text-decoration:none; }
        .q-actions{ display:flex; justify-content:flex-end; margin-top:20px; }

        /* === HASIL === */
        .result-emoji{ font-size:3.4rem; text-align:center; }
        .result-score{ font-size:2.6rem; font-weight:800; text-align:center; color:#283228; }
        .result-msg{ text-align:center; color:#6b7280; margin-top:6px; }
        .note{ margin-top:16px; padding:12px 16px; border-radius:12px; background:#f3faf5; border:1px solid #cfe9d8; font-size:.9rem; color:#27613f; text-align:center; }
        .note a{ color:var(--accent); font-weight:700; }

        /* === PAPAN PERINGKAT === */
        .lb{ width:100%; border-collapse:separate; border-spacing:0; margin-top:8px; font-size:.92rem; }
        .lb th{ background:var(--color-primary-dark); color:#eef3e9; padding:11px 12px; text-align:left; font-size:.72rem; text-transform:uppercase; letter-spacing:.06em; }
        .lb th:first-child{ border-top-left-radius:10px; } .lb th:last-child{ border-top-right-radius:10px; }
        .lb td{ padding:11px 12px; border-bottom:1px solid #eef1ea; color:#283228; }
        .lb tr:last-child td{ border-bottom:0; }
        .lb tbody tr:nth-child(even){ background:#f8faf7; }
        .lb .rank{ font-weight:700; color:var(--accent); }
        .lb-badge{ display:inline-block; padding:2px 9px; border-radius:999px; font-size:.74rem; font-weight:700; background:#e4efd9; color:#3f6b2f; text-transform:capitalize; }
        .lb-empty{ color:#6b7280; text-align:center; padding:18px; }

        /* === FOOTER (markup footer.php) === */
        .main-footer{ background-color:#283228; color:#d4d4d4; padding:50px 40px 20px; border-top:5px solid #4CAF50; }
        .footer-container{ display:flex; justify-content:space-between; max-width:1200px; margin:0 auto; gap:40px; flex-wrap:wrap; }
        .footer-column{ flex:1; min-width:200px; }
        .footer-column h3{ color:#fff; font-size:1.2rem; font-weight:600; margin-bottom:20px; position:relative; }
        .footer-column h3::after{ content:''; position:absolute; left:0; bottom:-5px; width:40px; height:3px; background-color:#8BC34A; border-radius:2px; }
        .about-us p{ font-size:.9rem; line-height:1.6; margin-bottom:20px; }
        .copyright{ font-size:.8rem; color:#6a746a; margin-top:30px; }
        .quick-links ul{ list-style:none; padding:0; }
        .quick-links a{ text-decoration:none; color:#d4d4d4; font-size:.95rem; line-height:2.2; transition:color .3s; }
        .quick-links a:hover{ color:#4CAF50; }
        .contact-info p{ font-size:.9rem; margin-bottom:20px; }
        .social-links p{ font-size:.9rem; margin-bottom:10px; color:#fff; }
        .social-links a{ color:#d4d4d4; margin-right:15px; display:inline-block; transition:color .3s ease, transform .3s ease; }
        .social-links svg{ width:28px; height:28px; stroke-width:1.5; }
        .social-links a:hover{ color:#8BC34A; transform:scale(1.1); }
    </style>
</head>
<body>

  <div class="min-h-screen flex flex-col">

    <header class="site-header">
      <?php $nav_active = 'kuis'; include __DIR__ . '/navbar.php'; ?>
    </header>

    <main class="flex-grow py-16 bg-gray-50">
      <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">

        <header class="text-center mb-10">
          <h1 class="text-4xl sm:text-5xl font-extrabold text-primary-dark mb-4 leading-tight" style="padding-top:30px;">
            Kuis <span class="text-primary-accent">Alam</span> <span style="color:#CE5600;">Nusantara</span>
          </h1>
          <p class="text-lg text-gray-600 max-w-4xl mx-auto">
            Seberapa kenal kamu dengan flora &amp; fauna khas Nusantara? Uji pengetahuanmu!
          </p>
        </header>

        <!-- ============ START SCREEN ============ -->
        <section id="screen-start">
          <div class="quiz-card">
            <div class="group-label">Pilih Kategori</div>
            <div class="chips" id="cat-chips">
              <button class="chip" data-cat="flora">Flora</button>
              <button class="chip" data-cat="fauna">Fauna</button>
              <button class="chip active" data-cat="campuran">Campuran</button>
            </div>

            <div class="group-label">Jumlah Soal</div>
            <div class="chips" id="len-chips">
              <button class="chip" data-len="5">5</button>
              <button class="chip active" data-len="10">10</button>
              <button class="chip" data-len="15">15</button>
            </div>

            <div style="text-align:center; margin-top:28px;">
              <button class="btn-primary" id="btn-start">Mulai Kuis</button>
            </div>
            <?php if (!isset($_SESSION['user_id'])): ?>
              <div class="note"><a href="login.php">Login</a> untuk menyimpan skormu dan masuk papan peringkat!</div>
            <?php endif; ?>
            <div id="start-error" class="note" style="display:none; background:#fdecea; border-color:#f5c6c2; color:#9e2b22;"></div>
          </div>

          <div class="quiz-card" style="margin-top:24px;">
            <h2 class="text-2xl font-bold text-gray-800">Papan Peringkat</h2>
            <div id="lb-start"><p class="lb-empty">Memuat…</p></div>
          </div>
        </section>

        <!-- ============ QUIZ SCREEN ============ -->
        <section id="screen-quiz" hidden>
          <div class="quiz-card">
            <div class="qbar">
              <span id="q-counter">Soal 1 / 10</span>
              <span id="q-score">Benar: 0</span>
            </div>
            <div class="pbar"><i id="q-progress"></i></div>

            <img id="q-image" class="q-image" alt="" hidden>
            <div class="q-prompt" id="q-prompt">…</div>
            <div class="opts" id="q-opts"></div>

            <div class="feedback" id="q-feedback">
              <div class="fb-head" id="fb-head"></div>
              <div class="fb-fact" id="fb-fact"></div>
            </div>

            <div class="q-actions">
              <button class="btn-primary" id="btn-next" hidden>Soal berikutnya →</button>
            </div>
          </div>
        </section>

        <!-- ============ RESULT SCREEN ============ -->
        <section id="screen-result" hidden>
          <div class="quiz-card">
            <div class="result-score"><span id="r-skor">0</span> / <span id="r-total">0</span></div>
            <div class="result-msg" id="r-msg"></div>
            <div class="pbar" style="margin-top:18px;"><i id="r-progress"></i></div>
            <div id="r-note"></div>
            <div style="text-align:center; margin-top:24px; display:flex; gap:10px; justify-content:center; flex-wrap:wrap;">
              <button class="btn-primary" id="btn-again">Main lagi</button>
              <a href="Flora.php" class="btn-ghost">Jelajahi Flora &amp; Fauna</a>
            </div>
          </div>

          <div class="quiz-card" style="margin-top:24px;">
            <h2 class="text-2xl font-bold text-gray-800">Papan Peringkat</h2>
            <div id="lb-result"><p class="lb-empty">Memuat…</p></div>
          </div>
        </section>

      </div>
    </main>

  </div>

  <?php $footer_auth = isset($_SESSION['user_id']); include __DIR__ . '/footer.php'; ?>

<script>
(function () {
  const API = 'quiz_api.php';
  const LETTERS = ['A', 'B', 'C', 'D'];
  const state = { kategori: 'campuran', jumlah: 10, questions: [], idx: 0, score: 0, locked: false };

  const $ = id => document.getElementById(id);
  function show(screen) {
    ['screen-start', 'screen-quiz', 'screen-result'].forEach(s => { $(s).hidden = (s !== screen); });
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  async function api(action, params) {
    const body = new URLSearchParams(Object.assign({ action }, params || {}));
    const r = await fetch(API, { method: 'POST', body, headers: { 'X-Requested-With': 'fetch' } });
    return r.json();
  }

  // ---- start screen selectors ----
  $('cat-chips').addEventListener('click', e => {
    const b = e.target.closest('.chip'); if (!b) return;
    [...$('cat-chips').children].forEach(c => c.classList.remove('active'));
    b.classList.add('active'); state.kategori = b.dataset.cat;
  });
  $('len-chips').addEventListener('click', e => {
    const b = e.target.closest('.chip'); if (!b) return;
    [...$('len-chips').children].forEach(c => c.classList.remove('active'));
    b.classList.add('active'); state.jumlah = parseInt(b.dataset.len, 10);
  });

  $('btn-start').addEventListener('click', startQuiz);
  $('btn-next').addEventListener('click', nextQuestion);
  $('btn-again').addEventListener('click', () => { loadLeaderboard('lb-start'); show('screen-start'); });

  async function startQuiz() {
    $('start-error').style.display = 'none';
    $('btn-start').disabled = true; $('btn-start').textContent = 'Memuat…';
    try {
      const res = await api('start', { kategori: state.kategori, jumlah: state.jumlah });
      if (!res.ok) { throw new Error(res.message || 'Gagal memulai kuis.'); }
      state.questions = res.questions; state.idx = 0; state.score = 0;
      show('screen-quiz'); renderQuestion();
    } catch (err) {
      $('start-error').textContent = err.message; $('start-error').style.display = 'block';
    } finally {
      $('btn-start').disabled = false; $('btn-start').textContent = 'Mulai Kuis';
    }
  }

  function renderQuestion() {
    const q = state.questions[state.idx];
    const total = state.questions.length;
    state.locked = false;

    $('q-counter').textContent = `Soal ${state.idx + 1} / ${total}`;
    $('q-score').textContent = `Benar: ${state.score}`;
    $('q-progress').style.width = (state.idx / total * 100) + '%';

    const img = $('q-image');
    if (q.image) { img.src = q.image; img.hidden = false; } else { img.hidden = true; img.removeAttribute('src'); }

    $('q-prompt').textContent = q.prompt;

    const wrap = $('q-opts'); wrap.innerHTML = '';
    q.options.forEach((text, i) => {
      const btn = document.createElement('button');
      btn.className = 'opt'; btn.type = 'button';
      const lab = document.createElement('span'); lab.className = 'lab'; lab.textContent = LETTERS[i] || (i + 1);
      const span = document.createElement('span'); span.textContent = text;
      btn.appendChild(lab); btn.appendChild(span);
      btn.addEventListener('click', () => chooseOption(i, btn));
      wrap.appendChild(btn);
    });

    const fb = $('q-feedback'); fb.className = 'feedback';
    $('btn-next').hidden = true;
  }

  async function chooseOption(choice, btn) {
    if (state.locked) return;
    state.locked = true;
    const buttons = [...$('q-opts').children];
    buttons.forEach(b => b.disabled = true);

    let res;
    try { res = await api('answer', { index: state.idx, choice }); }
    catch (e) { state.locked = false; buttons.forEach(b => b.disabled = false); return; }
    if (!res.ok) { state.locked = false; return; }

    if (res.correct) { state.score++; btn.classList.add('correct'); }
    else {
      btn.classList.add('wrong');
      if (buttons[res.correctIndex]) buttons[res.correctIndex].classList.add('correct');
    }
    $('q-score').textContent = `Benar: ${state.score}`;

    const fb = $('q-feedback');
    fb.className = 'feedback show ' + (res.correct ? 'good' : 'bad');
    $('fb-head').textContent = res.correct ? 'Benar!' : 'Kurang tepat';
    const fact = res.fact ? ` — ${res.fact}` : '';
    $('fb-fact').innerHTML = '';
    const strong = document.createElement('strong');
    strong.textContent = res.species + (res.latin ? ` (${res.latin})` : '');
    $('fb-fact').appendChild(strong);
    $('fb-fact').appendChild(document.createTextNode(fact + ' '));
    if (res.link) {
      const a = document.createElement('a');
      a.href = res.link; a.textContent = 'Pelajari →';
      $('fb-fact').appendChild(a);
    }

    const last = state.idx === state.questions.length - 1;
    const next = $('btn-next');
    next.textContent = last ? 'Lihat hasil →' : 'Soal berikutnya →';
    next.hidden = false;
  }

  function nextQuestion() {
    if (state.idx < state.questions.length - 1) { state.idx++; renderQuestion(); }
    else finishQuiz();
  }

  async function finishQuiz() {
    let res;
    try { res = await api('finish', {}); } catch (e) { return; }
    if (!res.ok) return;

    $('r-skor').textContent = res.skor;
    $('r-total').textContent = res.total;
    $('r-progress').style.width = res.persen + '%';

    let msg = 'Tetap semangat! Jelajahi halaman Flora & Fauna untuk belajar lebih banyak.';
    if (res.persen >= 90) { msg = 'Luar biasa! Kamu ahli keanekaragaman hayati Nusantara!'; }
    else if (res.persen >= 70) { msg = 'Hebat! Pengetahuanmu tentang satwa & tumbuhan Nusantara keren.'; }
    else if (res.persen >= 50) { msg = 'Lumayan! Sedikit lagi untuk jadi ahli.'; }
    $('r-msg').textContent = `${msg} (${res.persen}%)`;

    const note = $('r-note');
    if (res.logged_in && res.saved) note.innerHTML = '<div class="note">Skormu tersimpan di papan peringkat!</div>';
    else if (!res.logged_in) note.innerHTML = '<div class="note"><a href="login.php">Login</a> agar skormu tersimpan di papan peringkat.</div>';
    else note.innerHTML = '';

    renderLeaderboardInto('lb-result', res.leaderboard);
    show('screen-result');
  }

  // ---- leaderboard ----
  function renderLeaderboardInto(elId, list) {
    const el = $(elId);
    if (!list || !list.length) { el.innerHTML = '<p class="lb-empty">Belum ada skor. Jadilah yang pertama!</p>'; return; }
    const KAT = { flora: 'Flora', fauna: 'Fauna', campuran: 'Campuran' };
    let html = '<table class="lb"><thead><tr><th>#</th><th>Nama</th><th>Kategori</th><th>Skor</th><th>%</th></tr></thead><tbody>';
    list.forEach((row, i) => {
      const esc = s => String(s == null ? '' : s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
      const kat = KAT[String(row.kategori || '').toLowerCase()] || row.kategori || '—';
      html += `<tr><td class="rank">${i + 1}</td><td>${esc(row.username)}</td>`
            + `<td><span class="lb-badge">${esc(kat)}</span></td>`
            + `<td>${esc(row.skor)}/${esc(row.total)}</td><td>${esc(row.persen)}%</td></tr>`;
    });
    html += '</tbody></table>';
    el.innerHTML = html;
  }

  async function loadLeaderboard(elId) {
    try { const res = await api('leaderboard', {}); if (res.ok) renderLeaderboardInto(elId, res.leaderboard); }
    catch (e) { $(elId).innerHTML = '<p class="lb-empty">Gagal memuat papan peringkat.</p>'; }
  }

  // initial load
  loadLeaderboard('lb-start');
})();
</script>
</body>
</html>
