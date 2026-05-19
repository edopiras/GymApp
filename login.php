<?php
require_once __DIR__ . '/auth.php';
startSession();

if (isLoggedIn()) {
    header('Location: ' . APP_URL . '/index.php');
    exit;
}

$error   = '';
$success = '';
$tab     = 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';

    if ($action === 'login') {
        $result = login(
            sanitize($_POST['email'] ?? ''),
            $_POST['password'] ?? ''
        );
        if ($result['success']) {
            header('Location: ' . APP_URL . '/index.php');
            exit;
        }
        $error = $result['message'];

    } elseif ($action === 'register') {
        $tab = 'register';
        $result = register(
            sanitize($_POST['nome'] ?? ''),
            sanitize($_POST['cognome'] ?? ''),
            sanitize($_POST['email'] ?? ''),
            $_POST['password'] ?? ''
        );
        if ($result['success']) {
            $success = $result['message'];
            $tab = 'login';
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="it" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GymApp - Accedi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/style.css">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
</head>
<body>
<div class="login-wrapper">
    <div class="login-container">

        <div class="login-logo">
            <span class="logo-icon">💪</span>
            <div class="logo-text">GymApp</div>
            <p style="color: var(--text-3); font-size: 13px; margin-top: 4px;">Il tuo coach digitale</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div class="login-card">
            <div class="login-tabs">
                <button class="login-tab <?= $tab === 'login' ? 'active' : '' ?>" onclick="switchTab('login')">Accedi</button>
                <button class="login-tab <?= $tab === 'register' ? 'active' : '' ?>" onclick="switchTab('register')">Registrati</button>
            </div>

            <!-- LOGIN FORM -->
            <div id="tab-login" class="tab-pane" style="<?= $tab !== 'login' ? 'display:none' : '' ?>">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="login">
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="la-tua@email.it" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block btn-lg mt-4">
                        <i data-lucide="log-in"></i> Accedi
                    </button>
                </form>
                <p class="text-center mt-4 text-sm text-muted">
                    Demo: <code>luca@example.it</code> / <code>password</code><br>
                    Admin: <code>admin@gymapp.it</code> / <code>password</code>
                </p>
            </div>

            <!-- REGISTER FORM -->
            <div id="tab-register" class="tab-pane" style="<?= $tab !== 'register' ? 'display:none' : '' ?>">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="register">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div class="form-group">
                            <label class="form-label">Nome</label>
                            <input type="text" name="nome" class="form-control" placeholder="Mario" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Cognome</label>
                            <input type="text" name="cognome" class="form-control" placeholder="Rossi" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="mario@email.it" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Minimo 8 caratteri" required minlength="8">
                    </div>
                    <button type="submit" class="btn btn-primary btn-block btn-lg mt-4">
                        <i data-lucide="user-plus"></i> Crea account
                    </button>
                </form>
            </div>
        </div>

    </div>
</div>
<script src="<?= APP_URL ?>/app.js"></script>
<script>
lucide.createIcons();
function switchTab(tab) {
    document.querySelectorAll('.tab-pane').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.login-tab').forEach(el => el.classList.remove('active'));
    document.getElementById('tab-' + tab).style.display = 'block';
    event.currentTarget.classList.add('active');
}
</script>
</body>
</html>
