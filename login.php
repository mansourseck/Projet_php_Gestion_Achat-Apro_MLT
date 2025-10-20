<?php
require_once 'auth_config.php';

if ($auth->isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$message = '';
$message_type = '';

if ($_POST && isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $message = 'Veuillez remplir tous les champs';
        $message_type = 'danger';
    } else {
        $result = $auth->login($email, $password, false);
        $message = $result['message'];
        $message_type = $result['success'] ? 'success' : 'danger';

        if ($result['success']) {
            header('Location: index.php');
            exit;
        }
    }
}

if (isset($_GET['logout'])) {
    $message = 'Vous avez été déconnecté avec succès';
    $message_type = 'info';
}

if (isset($_GET['registered'])) {
    $message = 'Compte créé avec succès. Vous pouvez maintenant vous connecter.';
    $message_type = 'success';
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Connexion — Gestion & Dépenses</title>

  <!-- Font -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
  <!-- Icons -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

  <meta name="theme-color" content="#f5f9ff">

  <style>
    body{
        
        --fa-font-path: 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/webfonts';

        --fa-css-prefix: 'fa';
        --fa-z-index: 1000;

        --fa-primary-color: currentColor;
        --fa-secondary-color: currentColor;
        --fa-secondary-opacity: 0.4;
        --fa-animation-duration: 1s;
        --fa-animation-iteration-count: infinite;
        --fa-animation-timing-function: linear;
        --fa-beat-scale: 1.25;
        --fa-bounce-height: 1rem;
        --fa-fade-opacity: 0.4;
        --fa-flip-horizontal: none;
    }
    :root{
      --bg-1: #f5f9ff;
      --panel-bg: #ffffff;
      --muted: #6b7280;
      --text-color: #0f172a;
      --accent-1: #2563eb;
      --accent-2: #06b6d4;
      --soft-shadow: 0 12px 40px rgba(15, 23, 42, 0.08);
      --card-radius: 14px;
      --glass-border: rgba(15,23,42,0.04);
      --focus-ring: rgba(37,99,235,0.12);
    }

    html,body{ height:100%; margin:0; font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",Arial; -webkit-font-smoothing:antialiased; -moz-osx-font-smoothing:grayscale; background:var(--bg-1); color:var(--text-color); }

    .page {
      min-height:100vh;
      display:flex;
      align-items:center;
      justify-content:center;
      padding:28px;
    }

    .auth-card {
      width:100%;
      max-width:980px;
      display:grid;
      grid-template-columns: 1fr 420px;
      gap:20px;
      align-items:stretch;
      background: linear-gradient(180deg, rgba(255,255,255,0.98), rgba(250,250,252,0.98));
      border-radius: var(--card-radius);
      box-shadow: var(--soft-shadow);
      border: 1px solid var(--glass-border);
      overflow: hidden;
    }

    .auth-visual {
      padding:28px 32px;
      display:flex;
      flex-direction:column;
      justify-content:center;
      gap:14px;
      background: linear-gradient(135deg, rgba(37,99,235,0.03), rgba(6,182,212,0.02));
      min-height:320px;
    }

    .brand {
      display:flex;
      align-items:center;
      gap:14px;
    }
    .logo {
      width:64px; height:64px; border-radius:12px;
      background: linear-gradient(135deg,var(--accent-1),var(--accent-2));
      display:inline-flex; align-items:center; justify-content:center;
      color:#fff; font-weight:800; font-size:20px;
      box-shadow: 0 8px 26px rgba(37,99,235,0.12);
    }
    .brand h1{
      font-size:1.25rem; margin:0; font-weight:700; color:var(--text-color);
    }
    .tagline {
      color:var(--muted); font-size:0.98rem; line-height:1.45; max-width:36rem;
    }

    .neon-illu { margin-top:8px; display:block; width:100%; height:100%; min-height:180px; position:relative; }
    .neon-illu svg { width:100%; height:100%; display:block; }

    .auth-form {
      padding:28px 24px;
      background: var(--panel-bg);
      display:flex;
      flex-direction:column;
      gap:12px;
      min-height:320px;
    }

    .form-head { display:flex; align-items:center; justify-content:space-between; gap:12px; }
    .title { font-size:1.15rem; font-weight:700; margin:0; color:var(--text-color); }
    .subtitle { color:var(--muted); font-size:0.92rem; }

    .alert {
      border-radius:10px;
      padding:10px 14px;
      font-size:0.95rem;
      display:flex; align-items:center; justify-content:space-between;
      gap:12px;
      border:1px solid rgba(15,23,42,0.03);
      background: #fbfbff;
      color: var(--text-color);
    }
    .alert.success { border-left:4px solid #10b981; background: #f0fdf4; color: #065f46; }
    .alert.danger  { border-left:4px solid #ef4444; background: #fff5f5; color: #7f1d1d; }
    .alert.info    { border-left:4px solid #3b82f6; background: #eff6ff; color: #1e3a8a; }

    .field { position:relative; margin-bottom:8px; }
    .field input[type="email"],
    .field input[type="password"]{
      width:100%;
      padding:12px 44px 12px 12px;
      border-radius:10px;
      border:1px solid rgba(15,23,42,0.08);
      background: #fff;
      color:var(--text-color);
      font-size:0.98rem;
      outline:none;
      transition: box-shadow .14s ease, border-color .14s ease, transform .08s ease;
      box-sizing:border-box;
    }
    .field input::placeholder{ color: #94a3b8; }
    .field input:focus{
      border-color: var(--accent-1);
      box-shadow: 0 6px 18px var(--focus-ring);
      transform: translateY(-1px);
    }
    .field .icon {
      position:absolute;
      right:12px;
      top:50%;
      transform:translateY(-50%);
      color: #94a3b8;
      font-size:1.05rem;
      background:transparent;
      border:none;
    }

    .hint { font-size:0.87rem; color: #475569; margin-top:-6px; margin-bottom:6px; }

    .btn {
      display:inline-flex;
      align-items:center;
      justify-content:center;
      gap:10px;
      padding:12px 14px;
      border-radius:10px;
      border:none;
      cursor:pointer;
      font-weight:700;
      font-size:1rem;
      transition: transform .12s ease, box-shadow .12s ease;
      text-decoration:none;
    }
    .btn.primary {
      background: linear-gradient(90deg,var(--accent-1),#3b82f6);
      color:#fff;
      box-shadow: 0 8px 26px rgba(59,130,246,0.12);
      width:100%;
    }
    .btn.ghost {
      background:transparent;
      border:1px solid rgba(15,23,42,0.06);
      color:var(--text-color);
      width:100%;
    }
    .btn.primary:active{ transform: translateY(1px); }

    .links { display:flex; justify-content:space-between; gap:8px; align-items:center; margin-top:8px; font-size:0.92rem; }
    .links a{ color:var(--accent-1); text-decoration:none; font-weight:600; }
    .links a:hover { text-decoration:underline; }

    @media (max-width:880px){
      .auth-card{ grid-template-columns:1fr; max-width:92vw; }
      .auth-visual{ order:2; padding:20px; }
      .auth-form{ order:1; padding:20px; }
      .neon-illu{ min-height:120px; }
    }

    :focus{ outline: 3px solid rgba(37,99,235,0.12); outline-offset:3px; border-radius:8px; }
    .sr-only { position:absolute; left:-9999px; top:auto; width:1px; height:1px; overflow:hidden; }
  </style>
</head>
<body>
  <div class="page" role="main">
    <div class="auth-card" role="region" aria-label="Connexion">
      <div class="auth-visual" aria-hidden="false">
        <div class="brand" aria-hidden="true">
          <div class="logo" aria-hidden="true">GD</div>
          <div>
            <h1>Gestion & Dépenses</h1>
            <div class="tagline">Accédez rapidement à vos achats, contrôlez vos dépenses et suivez les budgets en toute clarté.</div>
          </div>
        </div>

        <div class="neon-illu" aria-hidden="true">
          <!-- lightweight SVG illustration -->
          <svg viewBox="0 0 800 300" preserveAspectRatio="xMidYMid meet" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Illustration">
            <defs>
              <linearGradient id="lg2" x1="0" x2="1">
                <stop offset="0" stop-color="#60a5fa" stop-opacity="0.9"/>
                <stop offset="1" stop-color="#06b6d4" stop-opacity="0.9"/>
              </linearGradient>
            </defs>
            <g stroke="url(#lg2)" stroke-width="1.3" fill="none" stroke-linecap="round" stroke-linejoin="round" opacity="0.9">
              <path d="M30 210 C150 120, 300 250, 430 170 S680 110,760 160" opacity="0.6"/>
              <path d="M40 160 C160 100, 310 140, 430 95 S620 40,760 100" opacity="0.45"/>
            </g>
            <g fill="#2563eb" opacity="0.9">
              <circle cx="70" cy="190" r="6"/>
              <circle cx="170" cy="130" r="5"/>
              <circle cx="300" cy="160" r="6"/>
              <circle cx="430" cy="95" r="7"/>
              <circle cx="720" cy="120" r="6"/>
            </g>
          </svg>
        </div>
      </div>

      <div class="auth-form">
        <div class="form-head">
          <div>
            <div class="title">Bienvenue</div>
            <div class="subtitle">Connectez-vous pour accéder au tableau de bord</div>
          </div>
          <div aria-hidden="true" style="font-size:.9rem; color:var(--muted);">
            <i class="fas fa-lock" aria-hidden="true"></i> Connexion sécurisée
          </div>
        </div>

        <?php if ($message): ?>
          <div class="alert <?= $message_type === 'success' ? 'success' : ($message_type==='info' ? 'info' : 'danger') ?>" role="status" aria-live="polite">
            <div class="msg"><?= htmlspecialchars($message) ?></div>
            <button type="button" class="btn" onclick="this.parentElement.style.display='none'" aria-label="Fermer le message" style="background:transparent; color:var(--text-color); border-radius:8px; padding:6px 8px;">
              <i class="fas fa-times"></i>
            </button>
          </div>
        <?php endif; ?>

        <form id="loginForm" method="POST" autocomplete="off" novalidate>
          <div class="field">
            <label for="email" class="sr-only">Adresse email</label>
            <input id="email" name="email" type="email" placeholder="email@exemple.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" aria-label="Adresse email">
            <button type="button" class="icon" aria-hidden="true"><i class="fas fa-envelope"></i></button>
          </div>

          <div class="field">
            <label for="password" class="sr-only">Mot de passe</label>
            <input id="password" name="password" type="password" placeholder="Mot de passe" required aria-label="Mot de passe">
            <button type="button" class="icon" id="togglePasswordBtn" aria-label="Afficher le mot de passe"><i class="fas fa-eye"></i></button>
          </div>

          <input type="hidden" name="login" value="1" />

          <button class="btn primary" type="submit" aria-label="Se connecter">
            <span style="display:inline-flex; align-items:center; gap:10px;">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" style="transform:translateY(-1px);"><path d="M12 2v4M12 22v-4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M22 12h-4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83" stroke="rgba(2,6,23,0.12)" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
              Se connecter
            </span>
          </button>

          <div class="links" style="margin-top:12px;">
            <a href="forgot-password.php">Mot de passe oublié ?</a>
            <a href="register.php">Créer un compte</a>
          </div>
        </form>

        <div style="margin-top:18px; color:#94a3b8; font-size:12px;">
          © <?= date('Y') ?> Gestion & Dépenses — Sécurisé · Performance · Audit
        </div>
      </div>
    </div>
  </div>

  <script>
    (function(){
      const pwd = document.getElementById('password');
      const btn = document.getElementById('togglePasswordBtn');
      const form = document.getElementById('loginForm');

      function setIcon(show){
        btn.innerHTML = show ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
      }

      btn.addEventListener('click', function(e){
        e.preventDefault();
        const show = pwd.type === 'password';
        pwd.type = show ? 'text' : 'password';
        setIcon(show);
        pwd.focus();
      });

      // Client-side validation with friendly inline messages
      function showInlineAlert(text, type){
        const existing = document.querySelector('.auth-form .alert');
        if (existing) existing.remove();
        const alert = document.createElement('div');
        alert.className = 'alert '+(type==='success' ? 'success' : (type==='info' ? 'info' : 'danger'));
        alert.setAttribute('role','status');
        alert.innerHTML = '<div class="msg">'+text+'</div><button type="button" class="btn" onclick="this.parentElement.remove()" aria-label="Fermer"><i class="fas fa-times"></i></button>';
        const container = document.querySelector('.auth-form');
        container.insertBefore(alert, container.querySelector('form'));
      }

      form.addEventListener('submit', function(e){
        const email = (document.getElementById('email').value || '').trim();
        const password = (pwd.value || '');
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (!email || !password) {
          e.preventDefault();
          showInlineAlert('Veuillez remplir tous les champs', 'danger');
          return false;
        }
        if (!emailRegex.test(email)) {
          e.preventDefault();
          showInlineAlert('Veuillez entrer une adresse email valide', 'danger');
          return false;
        }
        // let server handle authentication and rate-limiting
      });

      // UX niceties
      window.addEventListener('DOMContentLoaded', function(){ const em = document.getElementById('email'); if (em) em.focus(); });

      // Submit on Enter key in password field
      pwd.addEventListener('keydown', function(e){
        if (e.key === 'Enter') {
          e.preventDefault();
          form.requestSubmit();
        }
      });
    })();
  </script>
</body>
</html>