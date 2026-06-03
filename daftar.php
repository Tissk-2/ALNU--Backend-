<?php
require_once 'config.php';

$error = '';

// If already logged in, redirect
if (isset($_SESSION['user_id'])) {
    header("Location: Landing-Page2.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $username     = trim($_POST['username'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $password     = $_POST['password'] ?? '';

    if (empty($nama_lengkap) || empty($username) || empty($email) || empty($password)) {
        $error = "Semua field harus diisi.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } else {
        // Check if email or username already exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
        $check->bind_param("ss", $email, $username);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = "Email atau username sudah terdaftar.";
        } else {
            // Hash password and insert user
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $insert = $conn->prepare("INSERT INTO users (nama_lengkap, username, email, password, role) VALUES (?, ?, ?, ?, 'user')");
            $insert->bind_param("ssss", $nama_lengkap, $username, $email, $hashed);

            if ($insert->execute()) {
                // Account created — send them straight to the login page
                $insert->close();
                $check->close();
                header("Location: login.php?registered=1");
                exit();
            } else {
                $error = "Terjadi kesalahan. Coba lagi.";
            }
            $insert->close();
        }
        $check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar | Alam Nusantara</title>
    <style>
        :root { --color-primary: #386641; --color-dark: #2F4858; --color-light: #FFFFFF; --color-accent: #6A994E; --color-text-dark: #283228; --color-text-light: #FFFFFF; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Nunito', sans-serif; background-color: var(--color-light); line-height: 1.6; }
        .auth-page { display: flex; min-height: 100vh; }
        .auth-sidebar { width: 40%; display: none; }
        .sidebar-image { height: 100%; background-size: cover; background-position: center; display: flex; align-items: flex-end; padding: 30px; position: relative; }
        .sidebar-image::after { content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.4); z-index: 1; }
        .quote { color: var(--color-text-light); font-size: 1.5rem; font-weight: 600; z-index: 2; text-shadow: 1px 1px 3px rgba(0,0,0,0.7); }
        .auth-main { width: 100%; display: flex; justify-content: center; align-items: center; padding: 0px 20px 30px 20px; }
        @media (min-width: 768px) { .auth-sidebar { display: block; } .auth-main { width: 60%; } }
        .auth-form { width: 100%; max-width: 500px; background: var(--color-text-light); padding: 20px; border-radius: 12px; position: relative; }
        .btn-close { position: absolute; top: 14px; right: 14px; width: 42px; height: 42px; display: inline-flex; align-items: center; justify-content: center; border: 2px solid var(--color-primary); border-radius: 50%; background: var(--color-primary); color: var(--color-text-light); text-decoration: none; font-size: 1.5rem; font-weight: 700; line-height: 1; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.18); transition: background-color 0.2s, color 0.2s, border-color 0.2s, transform 0.15s; }
        .btn-close:hover { background-color: var(--color-text-light); color: var(--color-primary); border-color: var(--color-primary); transform: scale(1.08); }
        .form-logo-area { text-align: center; margin-bottom: 0px; }
        .form-logo-area img { max-width: 150px; height: auto; }
        .welcome-title { font-size: 2rem; font-weight: 700; color: var(--color-text-dark); text-align: center; margin-bottom: 10px; }
        .welcome-subtitle { font-size: 0.9rem; color: #6B7280; text-align: center; margin-bottom: 30px; line-height: 1.4; }
        .input-group { margin-bottom: 18px; }
        .input-group label { display: block; font-size: 0.85rem; font-weight: 600; color: var(--color-text-dark); margin-bottom: 6px; }
        .input-group input { width: 100%; padding: 10px 15px; border: 1px solid #D1D5DB; border-radius: 8px; font-size: 1rem; transition: border-color 0.3s, box-shadow 0.3s; }
        .input-group input:focus { border-color: var(--color-primary); outline: none; box-shadow: 0 0 0 2px rgba(56,102,65,0.2); }
        .input-group input::placeholder { color: #9CA3AF; }
        .password-wrapper { position: relative; }
        .password-wrapper input { padding-right: 44px; }
        .toggle-password { position: absolute; top: 50%; right: 8px; transform: translateY(-50%); background: none; border: none; padding: 6px; cursor: pointer; color: #9CA3AF; display: inline-flex; align-items: center; justify-content: center; }
        .toggle-password:hover { color: var(--color-primary); }
        .toggle-password svg { width: 20px; height: 20px; }
        .btn-auth { width: 100%; padding: 12px; background-color: var(--color-primary); color: var(--color-text-light); font-size: 1rem; font-weight: 600; border: none; border-radius: 8px; cursor: pointer; transition: background-color 0.3s, transform 0.1s; margin-top: 10px; }
        .btn-auth:hover { background-color: var(--color-accent); }
        .btn-auth:active { transform: scale(0.99); }
        .signup-link { text-align: center; font-size: 0.9rem; color: var(--color-text-dark); }
        .link-daftar { color: var(--color-primary); font-weight: 600; text-decoration: none; transition: color 0.3s; }
        .link-daftar:hover { color: var(--color-accent); text-decoration: underline; }

        /* Alert messages */
        .alert-error   { background: #FEE2E2; color: #B91C1C; border: 1px solid #FECACA; padding: 10px 15px; border-radius: 8px; margin-bottom: 18px; font-size: 0.9rem; text-align: center; }
        .alert-success { background: #D1FAE5; color: #065F46; border: 1px solid #A7F3D0; padding: 10px 15px; border-radius: 8px; margin-bottom: 18px; font-size: 0.9rem; text-align: center; }
    </style>
</head>
<body>
<div class="auth-page">
    <div class="auth-sidebar">
        <div class="sidebar-image" style="background-image: url('Rectangle 152.png');">
            <p class="quote">"Jelajahi flora dan fauna yang ada di Nusantara"</p>
        </div>
    </div>
    <div class="auth-main">
        <form class="auth-form" method="POST" action="daftar.php">

            <a href="index.php" class="btn-close" aria-label="Tutup">&times;</a>

            <div class="form-logo-area">
                <img src="Rectangle 153.png" alt="ALNU Alam Nusantara Logo">
            </div>

            <h1 class="welcome-title">SELAMAT DATANG DI ALNU!</h1>
            <p class="welcome-subtitle">Daftar sekarang untuk dapat menjelajahi<br>flora dan fauna yang ada di Nusantara!</p>

            <?php if (!empty($error)): ?>
                <div class="alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="input-group">
                <label for="nama_lengkap">Nama Lengkap</label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" placeholder="Masukkan Nama Lengkap Anda" required value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? '') ?>">
            </div>

            <div class="input-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="Masukkan Username Anda" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
            </div>

            <div class="input-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="Masukkan Email Anda" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="input-group">
                <label for="password">Password</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" placeholder="Buat Kata Sandi (min. 6 karakter)" required>
                    <button type="button" class="toggle-password" aria-label="Tampilkan kata sandi" onclick="togglePassword('password', this)">
                        <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="icon-eye-off" style="display:none;" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-auth">Daftar</button>

            <p class="signup-link">Sudah punya akun? <a href="login.php" class="link-daftar">Masuk</a></p>
        </form>
    </div>
</div>
<script>
function togglePassword(fieldId, btn) {
    const input = document.getElementById(fieldId);
    const show  = input.type === 'password';
    input.type  = show ? 'text' : 'password';
    btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    btn.querySelector('.icon-eye').style.display     = show ? 'none' : '';
    btn.querySelector('.icon-eye-off').style.display = show ? '' : 'none';
}
</script>
</body>
</html>