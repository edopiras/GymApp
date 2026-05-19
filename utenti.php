<?php
$titoloPagina = 'Gestione Utenti';
require_once __DIR__ . '/auth.php';
requireAdmin();
$user = getCurrentUser();
$db = db();

$success = '';
$error = '';

// Azioni POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'ingressi') {
        $uid = (int)$_POST['user_id'];
        $qty = (int)$_POST['quantita'];
        $db->prepare("UPDATE users SET ingressi_rimanenti = ingressi_rimanenti + ?, ingressi_totali = ingressi_totali + ? WHERE id = ?")
           ->execute([$qty, $qty, $uid]);
        $success = "Aggiunti $qty ingressi all'utente.";

    } elseif ($action === 'toggle_attivo') {
        $uid = (int)$_POST['user_id'];
        $db->prepare("UPDATE users SET attivo = 1 - attivo WHERE id = ?")->execute([$uid]);
        $success = 'Stato utente aggiornato.';

    } elseif ($action === 'cambia_ruolo') {
        $uid   = (int)$_POST['user_id'];
        $ruolo = $_POST['ruolo'] === 'admin' ? 'admin' : 'cliente';
        $db->prepare("UPDATE users SET ruolo = ? WHERE id = ?")->execute([$ruolo, $uid]);
        $success = 'Ruolo aggiornato.';
    }
}

$cerca = sanitize($_GET['cerca'] ?? '');
$sql = "SELECT u.*, p.nome AS palestra_nome FROM users u LEFT JOIN palestre p ON u.palestra_id = p.id";
if ($cerca) {
    $sql .= " WHERE u.nome LIKE ? OR u.cognome LIKE ? OR u.email LIKE ?";
    $params = ["%$cerca%", "%$cerca%", "%$cerca%"];
} else {
    $params = [];
}
$sql .= " ORDER BY u.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$utenti = $stmt->fetchAll();

require_once __DIR__ . '/header.php';
?>

<div class="page-header flex justify-between items-center">
    <div>
        <div class="page-title">Gestione <span>Utenti</span></div>
        <div class="page-subtitle"><?= count($utenti) ?> utenti registrati</div>
    </div>
</div>

<?php if ($success): ?>
<div class="alert alert-success"><i data-lucide="check-circle"></i> <?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<!-- Ricerca -->
<form method="GET" class="card mb-6">
    <div style="display:flex;gap:12px">
        <input type="text" name="cerca" class="form-control" placeholder="🔍 Cerca utente..." value="<?= htmlspecialchars($cerca) ?>" style="flex:1">
        <button type="submit" class="btn btn-primary"><i data-lucide="search"></i></button>
        <?php if ($cerca): ?>
        <a href="?" class="btn btn-outline">Reset</a>
        <?php endif; ?>
    </div>
</form>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Utente</th>
                    <th>Email</th>
                    <th>Ruolo</th>
                    <th>Palestra</th>
                    <th>Ingressi</th>
                    <th>Stato</th>
                    <th>Azioni</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($utenti as $u): ?>
                <tr>
                    <td class="text-muted text-sm">#<?= $u['id'] ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px">
                            <div style="width:32px;height:32px;border-radius:50%;background:var(--accent-dim);border:1px solid var(--accent);display:flex;align-items:center;justify-content:center;font-family:'Syne',sans-serif;font-size:12px;font-weight:800;color:var(--accent)">
                                <?= strtoupper(substr($u['nome'], 0, 1)) ?>
                            </div>
                            <div>
                                <div style="font-weight:500"><?= sanitize($u['nome']) ?> <?= sanitize($u['cognome']) ?></div>
                                <div class="text-xs text-muted">dal <?= date('d/m/Y', strtotime($u['created_at'])) ?></div>
                            </div>
                        </div>
                    </td>
                    <td class="text-sm"><?= sanitize($u['email']) ?></td>
                    <td>
                        <span class="badge badge-<?= $u['ruolo'] === 'admin' ? 'warning' : 'info' ?>">
                            <?= ucfirst($u['ruolo']) ?>
                        </span>
                    </td>
                    <td class="text-sm"><?= sanitize($u['palestra_nome'] ?? '—') ?></td>
                    <td>
                        <span style="font-family:'Bebas Neue',sans-serif;font-size:20px;color:var(--accent)"><?= $u['ingressi_rimanenti'] ?></span>
                        <span class="text-xs text-muted">/ <?= $u['ingressi_totali'] ?></span>
                    </td>
                    <td>
                        <span class="badge badge-<?= $u['attivo'] ? 'success' : 'danger' ?>">
                            <?= $u['attivo'] ? 'Attivo' : 'Sospeso' ?>
                        </span>
                    </td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap">
                            <!-- Aggiungi ingressi -->
                            <button onclick="openModal('modal-ingressi-<?= $u['id'] ?>')" class="btn btn-success btn-sm" title="Aggiungi ingressi">
                                <i data-lucide="plus-circle"></i>
                            </button>
                            <!-- Toggle attivo -->
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="action" value="toggle_attivo">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn btn-<?= $u['attivo'] ? 'danger' : 'success' ?> btn-sm"
                                    title="<?= $u['attivo'] ? 'Sospendi' : 'Riattiva' ?>">
                                    <i data-lucide="<?= $u['attivo'] ? 'user-x' : 'user-check' ?>"></i>
                                </button>
                            </form>
                            <!-- Scheda -->
                            <a href="<?= APP_URL ?>/schede_admin.php?user_id=<?= $u['id'] ?>" class="btn btn-outline btn-sm" title="Gestisci scheda">
                                <i data-lucide="dumbbell"></i>
                            </a>
                        </div>

                        <!-- Modal ingressi -->
                        <div id="modal-ingressi-<?= $u['id'] ?>" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.7);z-index:200;align-items:center;justify-content:center" class="modal-overlay">
                            <div style="background:var(--bg-2);border:1px solid var(--border);border-radius:var(--radius-xl);padding:32px;max-width:360px;width:90%;position:relative">
                                <h3 style="font-family:'Syne',sans-serif;font-weight:700;margin-bottom:4px">Aggiungi ingressi</h3>
                                <p class="text-sm text-muted mb-6"><?= sanitize($u['nome']) ?> <?= sanitize($u['cognome']) ?></p>
                                <form method="POST">
                                    <input type="hidden" name="action" value="ingressi">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <div class="form-group">
                                        <label class="form-label">Quantità ingressi</label>
                                        <input type="number" name="quantita" class="form-control" min="1" max="100" value="10" required>
                                    </div>
                                    <div style="display:flex;gap:10px">
                                        <button type="submit" class="btn btn-primary" style="flex:1">Aggiungi</button>
                                        <button type="button" onclick="document.getElementById('modal-ingressi-<?= $u['id'] ?>').style.display='none'" class="btn btn-outline">Annulla</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.querySelectorAll('.modal-overlay').forEach(m => {
    m.style.display = 'none';
});
function openModal(id) {
    document.getElementById(id).style.display = 'flex';
}
document.querySelectorAll('.modal-overlay').forEach(m => {
    m.addEventListener('click', function(e) {
        if (e.target === m) m.style.display = 'none';
    });
});
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
