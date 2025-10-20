<?php
require_once 'auth_config.php';

$message = '';
$message_type = '';

// Traitement du formulaire d'inscription
if ($_POST && isset($_POST['register'])) {
    $data = [
        'nom' => trim($_POST['nom']),
        'email' => trim($_POST['email']),
        'password' => $_POST['password'],
        'confirm_password' => $_POST['confirm_password']
    ];
    if (empty($data['nom']) || empty($data['email']) || empty($data['password'])) {
        $message = 'Veuillez remplir tous les champs obligatoires';
        $message_type = 'danger';
    } else {
        $result = $auth->register($data);
        $message = $result['message'];
        $message_type = $result['success'] ? 'success' : 'danger';
        if ($result['success']) {
            header('Location: login.php?registered=1');
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un compte - Gestion des Dépenses</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
        }
        body {
            background: #f6f8fc;
            min-height: 100vh;
            font-family: 'Segoe UI', 'Roboto', Arial, sans-serif;
        }
        .center-card-wrapper {
            min-height: 100vh;
            width: 100vw;
            display: flex;
            align-items: center;
            justify-content: center;
            padding-top: 48px;
            padding-bottom: 48px;
            box-sizing: border-box;
        }
        .register-card {
            background: #fff;
            border-radius: 17px;
            border: 2px solid #4076e2;
            box-shadow: 0 4px 24px rgba(80,100,130,0.10),0 1.5px 8px rgba(80,100,130,0.04);
            padding: 2.6rem 2.7rem 1.7rem 2.7rem;
            width: 100%;
            max-width: 650px;
            min-width: 0;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            justify-content: center;
            margin: 0;
        }
        .icon-container {
            text-align: center;
            margin-bottom: 0.7rem;
        }
        .icon-container i {
            font-size: 2.3rem;
            color: #4076e2;
            margin-bottom: 0.2rem;
        }
        .register-title {
            font-size: 2rem;
            font-weight: 700;
            color: #232931;
            margin-bottom: 2px;
            text-align: center;
        }
        .register-subtitle {
            font-size: 1.08rem;
            color: #8d99ae;
            margin-bottom: 22px;
            text-align: center;
        }
        .alert {
            padding: 10px 14px;
            border-radius: 6px;
            margin-bottom: 1rem;
            font-size: 0.97rem;
            position: relative;
            border: 1px solid transparent;
        }
        .alert-success { background: #e6f7e6; color: #297035; border-color: #b5e2b5; }
        .alert-danger { background: #fdeaea; color: #b72c2c; border-color: #f3c2c2; }
        .alert-info { background: #e8f4fd; color: #296a8e; border-color: #b5d4ea; }
        .btn-close {
            position: absolute;
            top: 7px; right: 10px;
            background: none; border: none;
            font-size: 1.08rem;
            color: #666; cursor: pointer;
        }
        .form-group {
            margin-bottom: 1.1rem;
            position: relative;
        }
        .form-label {
            display: block;
            margin-bottom: 0.23rem;
            color: #495057;
            font-weight: 500;
            letter-spacing: 0.03em;
            font-size: 1.07rem;
        }
        .form-input {
            width: 100%;
            padding: 12px 42px 12px 14px;
            font-size: 1.09rem;
            border: 1.1px solid #d4d8e5;
            border-radius: 11px;
            outline: none;
            transition: border-color 0.2s;
            background: #f6f8fc;
            color: #222;
            box-sizing: border-box;
        }
        .form-input:focus {
            border-color: #4076e2;
            background: #fff;
        }
        .password-toggle {
            position: absolute;
            right: 14px;
            top: 36px;
            transform: translateY(-50%);
            cursor: pointer;
            color: #aaa;
            font-size: 1.13rem;
            z-index: 2;
            background: none;
            border: none;
        }
        .password-strength {
            height: 4px;
            border-radius: 2px;
            margin-top: 5px;
            transition: all 0.3s ease;
            width: 100%;
            background: #e9ecef;
            margin-bottom: 2px;
        }
        .strength-weak { background: #dc3545 !important; width: 25% !important; }
        .strength-fair { background: #fd7e14 !important; width: 50% !important; }
        .strength-good { background: #ffc107 !important; width: 75% !important; }
        .strength-strong { background: #28a745 !important; width: 100% !important; }
        .btn-register {
            background: #4076e2;
            color: #fff;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 1.13rem;
            padding: 13px 0;
            width: 100%;
            letter-spacing: 0.5px;
            margin-top: 12px;
            margin-bottom: 13px;
            box-shadow: 0 1.5px 6px rgba(64,118,226,0.09);
            transition: background 0.2s;
            cursor: pointer;
        }
        .btn-register:hover, .btn-register:focus {
            background: #2657b6;
        }
        .text-center {
            text-align: center;
        }
        .register-footer {
            text-align: center;
            margin-top: 0.7rem;
        }
        .register-footer a {
            text-decoration: none;
            color: #4076e2;
            font-weight: 500;
            transition: color 0.16s;
            border: 1px solid #4076e2;
            border-radius: 10px;
            padding: 5px 16px;
            display: inline-block;
            margin-top: 3px;
            font-size: 1.03rem;
            background: transparent;
        }
        .register-footer a:hover {
            text-decoration: underline;
            color: #fff;
            background: #4076e2;
        }
        @media (max-width: 900px) {
            .register-card { max-width: 98vw; }
        }
        @media (max-width: 600px) {
            .register-card {
                padding: 1.2rem 0.5rem 1.2rem 0.5rem;
                border-radius: 11px;
            }
            .center-card-wrapper {
                padding-top: 18px;
                padding-bottom: 18px;
            }
        }
    </style>
</head>
<body>
    <div class="center-card-wrapper">
        <div class="register-card">
            <div class="icon-container">
                <i class="fas fa-user-plus"></i>
            </div>
            <div class="register-title">Créer un compte</div>
            <div class="register-subtitle">Rejoignez la gestion des dépenses</div>
            <?php if ($message): ?>
                <div class="alert alert-<?= $message_type ?>">
                    <?= htmlspecialchars($message) ?>
                    <button type="button" class="btn-close" onclick="this.parentElement.style.display='none';">&times;</button>
                </div>
            <?php endif; ?>
            <form method="POST" id="registerForm" autocomplete="off">
                <div class="form-group">
                    <label for="nom" class="form-label">Nom complet *</label>
                    <input type="text" class="form-input" id="nom" name="nom" placeholder="Nom complet" required 
                        value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="email" class="form-label">Adresse email *</label>
                    <input type="email" class="form-input" id="email" name="email" placeholder="name@example.com" required 
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="password" class="form-label">Mot de passe *</label>
                    <input type="password" class="form-input" id="password" name="password" placeholder="Mot de passe" required>
                    <button type="button" class="password-toggle" tabindex="-1" onclick="togglePassword('password', 'toggleIcon1')" aria-label="Afficher le mot de passe">
                        <span id="toggleIcon1">&#128065;</span>
                    </button>
                    <div class="password-strength" id="passwordStrength"></div>
                </div>
                <div class="form-group">
                    <label for="confirm_password" class="form-label">Confirmer le mot de passe *</label>
                    <input type="password" class="form-input" id="confirm_password" name="confirm_password" placeholder="Confirmer le mot de passe" required>
                    <button type="button" class="password-toggle" tabindex="-1" onclick="togglePassword('confirm_password', 'toggleIcon2')" aria-label="Afficher le mot de passe">
                        <span id="toggleIcon2">&#128065;</span>
                    </button>
                </div>
                <button type="submit" name="register" class="btn-register">
                    Créer le compte
                </button>
            </form>
            <div class="register-footer">
                <span>Vous avez déjà un compte ? </span>
                <a href="login.php">Se connecter</a>
            </div>
        </div>
    </div>
    <script>
        // Toggle password visibility
        function togglePassword(fieldId, iconId) {
            const passwordField = document.getElementById(fieldId);
            const toggleIcon = document.getElementById(iconId);
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleIcon.textContent = '🙈';
            } else {
                passwordField.type = 'password';
                toggleIcon.textContent = '👁️';
            }
        }
        // Password strength indicator
        function checkPasswordStrength(password) {
            let strength = 0;
            if (password.length >= 6) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^A-Za-z0-9]/)) strength++;
            const strengthBar = document.getElementById('passwordStrength');
            if (strengthBar) {
                strengthBar.className = 'password-strength';
                switch(strength) {
                    case 0:
                    case 1:
                        strengthBar.classList.add('strength-weak');
                        break;
                    case 2:
                        strengthBar.classList.add('strength-fair');
                        break;
                    case 3:
                    case 4:
                        strengthBar.classList.add('strength-good');
                        break;
                    case 5:
                        strengthBar.classList.add('strength-strong');
                        break;
                }
            }
            return strength;
        }
        // Real-time password strength check
        document.getElementById('password').addEventListener('input', function() {
            checkPasswordStrength(this.value);
            validatePasswordMatch();
        });
        // Password match validation
        function validatePasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const confirmField = document.getElementById('confirm_password');
            if (confirmPassword && password !== confirmPassword) {
                confirmField.setCustomValidity('Les mots de passe ne correspondent pas');
                confirmField.classList.add('is-invalid');
            } else {
                confirmField.setCustomValidity('');
                confirmField.classList.remove('is-invalid');
            }
        }
        document.getElementById('confirm_password').addEventListener('input', validatePasswordMatch);
        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const email = document.getElementById('email').value;
            const nom = document.getElementById('nom').value.trim();
            if (!nom || !email || !password || !confirmPassword) {
                e.preventDefault();
                alert('Veuillez remplir tous les champs obligatoires');
                return false;
            }
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                alert('Veuillez entrer une adresse email valide');
                return false;
            }
            if (checkPasswordStrength(password) < 2) {
                e.preventDefault();
                alert('Le mot de passe est trop faible. Utilisez au moins 6 caractères avec des lettres et des chiffres.');
                return false;
            }
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Les mots de passe ne correspondent pas');
                return false;
            }
        });
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('nom').focus();
        });
    </script>
</body>
</html>