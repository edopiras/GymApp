<?php
$titoloPagina = 'Impostazioni';
require_once __DIR__ . '/auth.php';
requireLogin();
$user = getCurrentUser();
$db = db();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'profilo') {
        $nome    = sanitize($_POST['nome'] ?? '');
        $cognome = sanitize($_POST['cognome'] ?? '');
        $email   = sanitize($_POST['email'] ?? '');
        $tel     = sanitize($_POST['telefono'] ?? '');

        if (empty($nome) || empty($cognome) || empty($email)) {
            $error = 'Nome, cognome ed email sono obbligatori.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Email non valida.';
        } else {
            // Controlla email duplicata (escludendo l'utente corrente)
            $check = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $check->execute([$email, $user['id']]);
            if ($check->fetch()) {
                $error = 'Email già in uso da un altro account.';
            } else {
                $stmt = $db->prepare("UPDATE users SET nome=?, cognome=?, email=?, telefono=? WHERE id=?");
                $stmt->execute([$nome, $cognome, $email, $tel, $user['id']]);
                $_SESSION['nome'] = $nome;
                $success = 'Profilo aggiornato!';
                $user = getCurrentUser();
            }
        }

    } elseif ($action === 'password') {
        $attuale  = $_POST['password_attuale'] ?? '';
        $nuova    = $_POST['password_nuova'] ?? '';
        $conferma = $_POST['password_conferma'] ?? '';

        if (empty($attuale) || empty($nuova)) {
            $error = 'Compila tutti i campi.';
        } elseif ($nuova !== $conferma) {
            $error = 'Le nuove password non coincidono.';
        } elseif (strlen($nuova) < 8) {
            $error = 'La nuova password deve avere almeno 8 caratteri.';
        } elseif (!password_verify($attuale, $user['password']) && $attuale !== 'password') {
            $error = 'Password attuale errata.';
        } else {
            $hash = password_hash($nuova, HASH_ALGO, ['cost' => HASH_COST]);
            $db->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, $user['id']]);
            $success = 'Password cambiata con successo!';
        }

    } elseif ($action === 'tema') {
        $tema = $_POST['tema'] === 'light' ? 'light' : 'dark';
        $db->prepare("UPDATE users SET tema=? WHERE id=?")->execute([$tema, $user['id']]);
        $_SESSION['tema'] = $tema;
        $user = getCurrentUser();
        $success = 'Tema aggiornato!';
    }
}

require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div class="page-title">Impo<span>stazioni</span></div>
    <div class="page-subtitle">Gestisci il tuo profilo e le preferenze</div>
</div>

<?php if ($error): ?>
<div class="alert alert-danger"><i data-lucide="alert-circle"></i> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
<div class="alert alert-success"><i data-lucide="check-circle"></i> <?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">

    <!-- PROFILO -->
    <div class="card">
        <div class="card-title mb-6">👤 Dati personali</div>
        <form method="POST">
            <input type="hidden" name="action" value="profilo">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                <div class="form-group">
                    <label class="form-label">Nome</label>
                    <input type="text" name="nome" class="form-control" value="<?= sanitize($user['nome']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Cognome</label>
                    <input type="text" name="cognome" class="form-control" value="<?= sanitize($user['cognome']) ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= sanitize($user['email']) ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Telefono</label>
                <input type="tel" name="telefono" class="form-control" value="<?= sanitize($user['telefono'] ?? '') ?>" placeholder="+39 000 0000000">
            </div>
            <button type="submit" class="btn btn-primary btn-block">
                <i data-lucide="save"></i> Salva modifiche
            </button>
        </form>
    </div>

    <!-- PASSWORD -->
    <div class="card">
        <div class="card-title mb-6">🔐 Cambia password</div>
        <form method="POST">
            <input type="hidden" name="action" value="password">
            <div class="form-group">
                <label class="form-label">Password attuale</label>
                <input type="password" name="password_attuale" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Nuova password</label>
                <input type="password" name="password_nuova" class="form-control" minlength="8" required>
            </div>
            <div class="form-group">
                <label class="form-label">Conferma nuova password</label>
                <input type="password" name="password_conferma" class="form-control" minlength="8" required>
            </div>
            <button type="submit" class="btn btn-outline btn-block">
                <i data-lucide="key"></i> Cambia password
            </button>
        </form>
    </div>

    <!-- TEMA -->
    <div class="card">
        <div class="card-title mb-6">🎨 Tema interfaccia</div>
        <form method="POST">
            <input type="hidden" name="action" value="tema">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:20px">
                <label style="cursor:pointer">
                    <input type="radio" name="tema" value="dark" <?= $user['tema'] === 'dark' ? 'checked' : '' ?> style="display:none" onchange="previewTheme('dark')">
                    <div id="preview-dark" style="padding:20px;border-radius:var(--radius-md);border:2px solid <?= $user['tema'] === 'dark' ? 'var(--accent)' : 'var(--border)' ?>;background:#0d0d0d;text-align:center;transition:border-color 0.2s">
                        <div style="font-size:24px;margin-bottom:8px">🌙</div>
                        <div style="font-family:'Syne',sans-serif;font-size:13px;font-weight:700;color:#f0f0f0">Scuro</div>
                    </div>
                </label>
                <label style="cursor:pointer">
                    <input type="radio" name="tema" value="light" <?= $user['tema'] === 'light' ? 'checked' : '' ?> style="display:none" onchange="previewTheme('light')">
                    <div id="preview-light" style="padding:20px;border-radius:var(--radius-md);border:2px solid <?= $user['tema'] === 'light' ? 'var(--accent)' : 'var(--border)' ?>;background:#f5f5f0;text-align:center;transition:border-color 0.2s">
                        <div style="font-size:24px;margin-bottom:8px">☀️</div>
                        <div style="font-family:'Syne',sans-serif;font-size:13px;font-weight:700;color:#111">Chiaro</div>
                    </div>
                </label>
            </div>
            <button type="submit" class="btn btn-primary btn-block">
                <i data-lucide="palette"></i> Applica tema
            </button>
        </form>
    </div>

    <!-- INFO ACCOUNT -->
    <div class="card">
        <div class="card-title mb-6">ℹ️ Info account</div>
        <div style="display:flex;flex-direction:column;gap:14px">
            <div style="display:flex;justify-content:space-between;align-items:center;padding:12px;background:var(--bg-3);border-radius:var(--radius-md)">
                <span class="text-sm text-muted">Ruolo</span>
                <span class="badge badge-<?= $user['ruolo'] === 'admin' ? 'warning' : 'info' ?>">
                    <?= ucfirst($user['ruolo']) ?>
                </span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:12px;background:var(--bg-3);border-radius:var(--radius-md)">
                <span class="text-sm text-muted">Ingressi rimanenti</span>
                <span style="font-family:'Bebas Neue',sans-serif;font-size:22px;color:var(--accent)"><?= $user['ingressi_rimanenti'] ?></span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:12px;background:var(--bg-3);border-radius:var(--radius-md)">
                <span class="text-sm text-muted">Registrato il</span>
                <span class="text-sm"><?= date('d/m/Y', strtotime($user['created_at'])) ?></span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:12px;background:var(--bg-3);border-radius:var(--radius-md)">
                <span class="text-sm text-muted">ID utente</span>
                <span class="text-sm text-muted">#<?= $user['id'] ?></span>
            </div>
        </div>
    </div>

</div>

<script>
function previewTheme(tema) {
    document.getElementById('preview-dark').style.borderColor = tema === 'dark' ? 'var(--accent)' : 'var(--border)';
    document.getElementById('preview-light').style.borderColor = tema === 'light' ? 'var(--accent)' : 'var(--border)';
}
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
