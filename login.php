<?php
// ================================================================
// login.php — Halaman Login E-SafetyLog K3
// ================================================================
if (session_status() === PHP_SESSION_NONE) session_start();

// Sudah login? Langsung ke dashboard
if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'koneksi.php';

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :u LIMIT 1");
        $stmt->execute([':u' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Login berhasil
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_nama'] = $user['nama'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['username']  = $user['username'];

            header('Location: index.php');
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — E-SafetyLog K3</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
/* ---- Reset & Base ---- */
*,*::before,*::after{box-sizing:border-box}
body{
  font-family:'Segoe UI',system-ui,-apple-system,sans-serif;
  min-height:100vh;margin:0;
  background:linear-gradient(135deg,#1a2535 0%,#243044 50%,#1a2535 100%);
  display:flex;align-items:center;justify-content:center;
  padding:24px 16px;
}

/* ---- Card ---- */
.login-card{
  background:#fff;border-radius:16px;
  box-shadow:0 20px 60px rgba(0,0,0,.35);
  width:100%;max-width:420px;overflow:hidden;
}

/* ---- Header ---- */
.login-header{
  background:linear-gradient(135deg,#e74c3c,#c0392b);
  padding:32px 36px 24px;text-align:center;color:#fff;
}
.login-header .shield{font-size:2.8rem;line-height:1;margin-bottom:8px;display:block}
.login-header h1{font-size:1.4rem;font-weight:800;margin:0 0 4px;letter-spacing:.3px}
.login-header p{font-size:.8rem;opacity:.85;margin:0}

/* ---- Body ---- */
.login-body{padding:28px 32px 32px}

/* ---- Label ---- */
.f-label{
  display:block;font-size:.78rem;font-weight:700;
  color:#6b7a99;margin-bottom:5px;text-transform:uppercase;letter-spacing:.4px
}

/* ---- Input ---- */
.f-input{
  width:100%;padding:10px 13px;font-size:.92rem;
  border:1.5px solid #dce3ed;border-radius:8px;
  outline:none;transition:border-color .15s,box-shadow .15s;
  font-family:inherit;color:#1a2535;background:#fff;
}
.f-input:focus{
  border-color:#e74c3c;
  box-shadow:0 0 0 3px rgba(231,76,60,.13);
}

/* ---- Password wrapper ---- */
.pw-wrap{position:relative}
.pw-wrap .f-input{padding-right:42px}
.pw-toggle{
  position:absolute;right:11px;top:50%;transform:translateY(-50%);
  background:none;border:none;cursor:pointer;color:#6b7a99;
  font-size:1.1rem;padding:0;line-height:1;
}
.pw-toggle:hover{color:#e74c3c}

/* ---- Error ---- */
.alert-err{
  background:#fff1f2;border:1px solid #fecdd3;color:#9f1239;
  border-radius:8px;padding:10px 14px;font-size:.85rem;margin-bottom:18px;
}

/* ---- Submit ---- */
.btn-login{
  width:100%;padding:11px;font-size:.95rem;font-weight:800;
  background:linear-gradient(135deg,#e74c3c,#c0392b);
  color:#fff;border:none;border-radius:8px;cursor:pointer;
  transition:transform .15s,box-shadow .15s;letter-spacing:.2px;
}
.btn-login:hover{
  transform:translateY(-1px);
  box-shadow:0 6px 18px rgba(231,76,60,.35);
}
.btn-login:active{transform:translateY(0)}
.btn-login:disabled{opacity:.7;cursor:not-allowed;transform:none}

/* ---- Footer ---- */
.login-footer{
  border-top:1px solid #eef2f7;
  padding:14px 32px;font-size:.76rem;
  color:#6b7a99;text-align:center;
}
.login-footer span{color:#e74c3c;font-weight:700}

/* ---- Demo hint ---- */
.demo-hint{
  background:#f8fafc;border:1px solid #dce3ed;border-radius:8px;
  padding:10px 14px;font-size:.78rem;color:#475569;margin-top:12px;
}
.demo-hint strong{color:#1a2535}
</style>
</head>
<body>

<div class="login-card">

  <!-- Header -->
  <div class="login-header">
    <span class="shield">🛡️</span>
    <h1>E-SAFETYLOG K3</h1>
    <p>Sistem Pelaporan Insiden Keselamatan Kerja</p>
  </div>

  <!-- Body -->
  <div class="login-body">

    <?php if ($error): ?>
    <div class="alert-err">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div style="margin-bottom:18px">
      <label class="f-label" for="username">Username</label>
      <input
        type="text"
        id="username"
        name="username"
        class="f-input"
        placeholder="Masukkan username..."
        autocomplete="username"
        value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
        required
        autofocus
      >
    </div>

    <div style="margin-bottom:22px">
      <label class="f-label" for="password">Password</label>
      <div class="pw-wrap">
        <input
          type="password"
          id="password"
          name="password"
          class="f-input"
          placeholder="Masukkan password..."
          autocomplete="current-password"
          required
        >
        <button type="button" class="pw-toggle" id="btnTogglePw" title="Tampilkan/sembunyikan password">
          👁️
        </button>
      </div>
    </div>

    <form method="POST" action="login.php" id="formLogin">
      <!-- Hidden inputs supaya nilai username/password ikut tersubmit -->
      <input type="hidden" id="h_username" name="username">
      <input type="hidden" id="h_password" name="password">
      <button type="submit" class="btn-login" id="btnLogin">🔐 Masuk Sekarang</button>
    </form>

    <!-- Info akun demo -->
    <div class="demo-hint">
      🔑 <strong>Akun Default:</strong><br>
      Admin &nbsp;→ <strong>admin</strong> / <strong>Admin@123</strong><br>
      Officer → <strong>officer</strong> / <strong>Officer@123</strong>
    </div>
  </div>

  <!-- Footer -->
  <div class="login-footer">
    Pemrograman Web Semester 4 &nbsp;·&nbsp;
    <span>E-SafetyLog K3</span> &nbsp;·&nbsp;
    Laragon + MySQL
  </div>

</div>

<script>
// ---- Toggle show/hide password ----
var pwInput  = document.getElementById('password');
var btnToggle = document.getElementById('btnTogglePw');
var shown = false;
btnToggle.addEventListener('click', function() {
  shown = !shown;
  pwInput.type = shown ? 'text' : 'password';
  btnToggle.textContent = shown ? '🙈' : '👁️';
});

// ---- Form submit: copy nilai ke hidden inputs ----
// (workaround agar username/password terbaca meski input di luar <form>)
document.getElementById('formLogin').addEventListener('submit', function(e) {
  document.getElementById('h_username').value = document.getElementById('username').value;
  document.getElementById('h_password').value = document.getElementById('password').value;
  var btn = document.getElementById('btnLogin');
  btn.disabled = true;
  btn.textContent = '⏳ Memeriksa...';
});

// ---- Enter di input username pindah ke password ----
document.getElementById('username').addEventListener('keydown', function(e){
  if(e.key === 'Enter'){ e.preventDefault(); document.getElementById('password').focus(); }
});

// ---- Enter di input password submit form ----
document.getElementById('password').addEventListener('keydown', function(e){
  if(e.key === 'Enter'){ e.preventDefault(); document.getElementById('formLogin').submit(); }
});
</script>

</body>
</html>