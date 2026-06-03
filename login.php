<?php
require_once 'config.php';

$error   = '';
$success = '';

// Show a success message after registering on the daftar page
if (isset($_GET['registered'])) {
    $success = "Akun berhasil dibuat! Silakan masuk.";
}

// If already logged in, redirect
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: Admin/dashboard_admin.php");
    } else {
        header("Location: Landing-Page2.php");
    }
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Email dan password tidak boleh kosong.";
    } else {
        // Find user by email
        $stmt = $conn->prepare("SELECT id, nama_lengkap, username, password, role, status FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'nonaktif') {
                $error = "Akun Anda telah dinonaktifkan. Hubungi administrator.";
            } else {
                // Save session
                $_SESSION['user_id']      = $user['id'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['username']     = $user['username'];
                $_SESSION['role']         = $user['role'];

                // "Ingat Kata Sandi" — create a persistent login cookie
                if (!empty($_POST['remember'])) {
                    // Random token; only its hash is stored in the DB, so a leaked
                    // database cannot be used to forge a login.
                    $token      = bin2hex(random_bytes(32));
                    $token_hash = hash('sha256', $token);

                    $save = $conn->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
                    $save->bind_param("si", $token_hash, $user['id']);
                    $save->execute();
                    $save->close();

                    // Cookie stores "id:token" and lasts 30 days
                    setcookie('remember_me', $user['id'] . ':' . $token, [
                        'expires'  => time() + 60 * 60 * 24 * 30,
                        'path'     => '/',
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]);
                }

                // Update last_login
                $update = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $update->bind_param("i", $user['id']);
                $update->execute();
                $update->close();

                // Redirect based on role
                if ($user['role'] === 'admin') {
                    header("Location: Admin/dashboard_admin.php");
                } else {
                    header("Location: Landing-Page2.php");
                }
                exit();
            }
        } else {
            $error = "Email atau password salah.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | Alam Nusantara</title>
    <style>
        :root {
            --color-primary: #386641;
            --color-dark: #2F4858;
            --color-light: #FFFFFF;
            --color-accent: #6A994E;
            --color-text-dark: #1F2937;
            --color-text-light: #FFFFFF;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Nunito', sans-serif; background-color: var(--color-light); line-height: 1.6; }
        .auth-page { display: flex; min-height: 100vh; }
        .auth-sidebar { width: 40%; display: none; }
        .sidebar-image { height: 100%; background-size: cover; background-position: center; display: flex; align-items: flex-end; padding: 30px; position: relative; }
        .sidebar-image::after { content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.4); z-index: 1; }
        .quote { color: var(--color-text-light); font-size: 1.5rem; font-weight: 600; z-index: 2; text-shadow: 1px 1px 3px rgba(0,0,0,0.7); }
        .auth-main { width: 100%; display: flex; justify-content: center; align-items: center; padding: 40px 20px; }
        @media (min-width: 768px) { .auth-sidebar { display: block; } .auth-main { width: 60%; padding: 0px 60px 30px 60px; } }
        .auth-form { width: 100%; max-width: 480px; background: var(--color-text-light); padding: 30px; border-radius: 12px; position: relative; }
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
        .remember-me { display: flex; align-items: center; margin-bottom: 20px; font-size: 0.9rem; }
        .remember-me input[type="checkbox"] { margin-right: 8px; appearance: none; -webkit-appearance: none; width: 18px; height: 18px; border: 1px solid #D1D5DB; border-radius: 4px; cursor: pointer; position: relative; }
        .remember-me input[type="checkbox"]:checked { background-color: var(--color-primary); border-color: var(--color-primary); }
        .remember-me input[type="checkbox"]:checked::after { content: '✓'; color: white; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); font-size: 12px; line-height: 1; }
        .remember-me label { color: var(--color-text-dark); font-weight: 400; }
        .btn-auth { width: 100%; padding: 12px; background-color: var(--color-primary); color: var(--color-text-light); font-size: 1rem; font-weight: 600; border: none; border-radius: 8px; cursor: pointer; transition: background-color 0.3s, transform 0.1s; margin-top: 10px; }
        .btn-auth:hover { background-color: var(--color-accent); }
        .btn-auth:active { transform: scale(0.99); }
        .signup-link { text-align: center; font-size: 0.9rem; color: var(--color-text-dark); }
        .link-daftar { color: var(--color-primary); font-weight: 600; text-decoration: none; transition: color 0.3s; }
        .link-daftar:hover { color: var(--color-accent); text-decoration: underline; }

        /* Alert messages */
        .alert-error   { background-color: #FEE2E2; color: #B91C1C; border: 1px solid #FECACA; padding: 10px 15px; border-radius: 8px; margin-bottom: 18px; font-size: 0.9rem; text-align: center; }
        .alert-success { background-color: #D1FAE5; color: #065F46; border: 1px solid #A7F3D0; padding: 10px 15px; border-radius: 8px; margin-bottom: 18px; font-size: 0.9rem; text-align: center; }
    </style>
</head>
<body>
<div class="auth-page">
    <div class="auth-sidebar">
        <div class="sidebar-image" style="background-image: url('Rectangle 155.png');">
            <p class="quote">"Jelajahi Kembali Flora dan Fauna yang ada di Nusantara"</p>
        </div>
    </div>
    <div class="auth-main">
        <form class="auth-form" method="POST" action="login.php">

            <a href="index.php" class="btn-close" aria-label="Tutup">&times;</a>

            <div class="form-logo-area">
                <img src="NU2.jpg" alt="ALNU Alam Nusantara Logo">
            </div>

            <h1 class="welcome-title">SELAMAT DATANG KEMBALI DI ALNU!</h1>
            <p class="welcome-subtitle">Jelajahi flora dan fauna yang ada di Nusantara!</p>

            <?php if (!empty($success)): ?>
                <div class="alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="input-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="Masukkan Email Anda" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="input-group">
                <label for="password">Password</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" placeholder="Masukkan Kata Sandi" required>
                    <button type="button" class="toggle-password" aria-label="Tampilkan kata sandi" onclick="togglePassword('password', this)">
                        <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="icon-eye-off" style="display:none;" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                    </button>
                </div>
            </div>

            <div class="remember-me">
                <input type="checkbox" id="remember" name="remember">
                <label for="remember">Ingat Kata Sandi</label>
            </div>

            <button type="submit" class="btn-auth">Masuk</button>

            <p class="signup-link">Tidak mempunyai akun? <a href="daftar.php" class="link-daftar">Daftar</a></p>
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
