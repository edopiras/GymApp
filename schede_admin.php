<?php
$titoloPagina = 'Gestione Schede';
require_once __DIR__ . '/auth.php';
requireAdmin();
$user = getCurrentUser();
$db = db();

$giorni = ['', 'Lunedì', 'Martedì', 'Mercoledì', 'Giovedì', 'Venerdì', 'Sabato', 'Domenica'];
$success = '';
$error = '';

$userId = (int)($_GET['user_id'] ?? 0);
$schedaId = (int)($_GET['scheda_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'crea_scheda') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $giorno = (int)($_POST['giorno_settimana'] ?? 0);
        $gruppo = sanitize($_POST['gruppo_muscolare'] ?? '');
        $nome = sanitize($_POST['nome'] ?? 'La mia scheda');

        if ($uid <= 0 || $giorno < 1 || $giorno > 7 || $gruppo === '') {
            $error = 'Compila tutti i campi della scheda.';
        } else {
            $db->prepare('UPDATE schede_allenamento SET attiva = 0 WHERE user_id = ? AND giorno_settimana = ?')
               ->execute([$uid, $giorno]);
            $db->prepare('INSERT INTO schede_allenamento (user_id, nome, giorno_settimana, gruppo_muscolare) VALUES (?, ?, ?, ?)')
               ->execute([$uid, $nome, $giorno, $gruppo]);
            $schedaId = (int)$db->lastInsertId();
            $userId = $uid;
            $success = 'Scheda creata. Aggiungi gli esercizi.';
        }
    } elseif ($action === 'aggiungi_esercizio') {
        $sid = (int)($_POST['scheda_id'] ?? 0);
        $nomeEs = sanitize($_POST['nome_esercizio'] ?? '');
        $serie = (int)($_POST['serie'] ?? 3);
        $rip = sanitize($_POST['ripetizioni'] ?? '10');
        $rec = (int)($_POST['recupero_sec'] ?? 60);

        if ($sid <= 0 || $nomeEs === '') {
            $error = 'Nome esercizio obbligatorio.';
        } else {
            $stmtOrd = $db->prepare('SELECT COALESCE(MAX(ordine), 0) + 1 FROM esercizi_scheda WHERE scheda_id = ?');
            $stmtOrd->execute([$sid]);
            $ordine = (int)$stmtOrd->fetchColumn();
            $db->prepare('INSERT INTO esercizi_scheda (scheda_id, nome_esercizio, serie, ripetizioni, recupero_sec, ordine) VALUES (?, ?, ?, ?, ?, ?)')
               ->execute([$sid, $nomeEs, max(1, $serie), $rip, max(0, $rec), $ordine]);
            $schedaId = $sid;
            $stmtU = $db->prepare('SELECT user_id FROM schede_allenamento WHERE id = ?');
            $stmtU->execute([$sid]);
            $userId = (int)$stmtU->fetchColumn();
            $success = 'Esercizio aggiunto.';
        }
    } elseif ($action === 'elimina_esercizio') {
        $eid = (int)($_POST['esercizio_id'] ?? 0);
        $sid = (int)($_POST['scheda_id'] ?? 0);
        $db->prepare('DELETE FROM esercizi_scheda WHERE id = ? AND scheda_id = ?')->execute([$eid, $sid]);
        $schedaId = $sid;
        $success = 'Esercizio rimosso.';
    }
}

$utenti = $db->query("SELECT id, nome, cognome, email FROM users WHERE attivo = 1 ORDER BY cognome, nome")->fetchAll();

if ($userId <= 0 && !empty($utenti)) {
    $userId = (int)$utenti[0]['id'];
}

$schede = [];
$scheda = null;
$esercizi = [];
$utenteSel = null;

if ($userId > 0) {
    $stmtU = $db->prepare('SELECT id, nome, cognome, email FROM users WHERE id = ?');
    $stmtU->execute([$userId]);
    $utenteSel = $stmtU->fetch();

    $stmtS = $db->prepare('SELECT * FROM schede_allenamento WHERE user_id = ? AND attiva = 1 ORDER BY giorno_settimana');
    $stmtS->execute([$userId]);
    $schede = $stmtS->fetchAll();
}

if ($schedaId > 0) {
    $stmtSc = $db->prepare('SELECT s.*, s.nome AS scheda_nome, u.nome AS utente_nome, u.cognome FROM schede_allenamento s JOIN users u ON s.user_id = u.id WHERE s.id = ?');
    $stmtSc->execute([$schedaId]);
    $scheda = $stmtSc->fetch();
    if ($scheda) {
        $userId = (int)$scheda['user_id'];
        $stmtE = $db->prepare('SELECT * FROM esercizi_scheda WHERE scheda_id = ? ORDER BY ordine');
        $stmtE->execute([$schedaId]);
        $esercizi = $stmtE->fetchAll();
    }
}

require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div class="page-title">Gestione <span>Schede</span></div>
    <div class="page-subtitle">Allenamenti personalizzati per utente</div>
</div>

<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<div class="card mb-6">
    <div class="card-title mb-6">Seleziona utente</div>
    <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
        <div class="form-group" style="flex:1;min-width:220px;margin:0">
            <label>Utente</label>
            <select name="user_id" class="form-control" onchange="this.form.submit()">
                <?php foreach ($utenti as $u): ?>
                <option value="<?= $u['id'] ?>" <?= $userId === (int)$u['id'] ? 'selected' : '' ?>>
                    <?= sanitize($u['cognome'] . ' ' . $u['nome']) ?> (<?= sanitize($u['email']) ?>)
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($schedaId): ?>
        <input type="hidden" name="scheda_id" value="<?= $schedaId ?>">
        <?php endif; ?>
        <a href="<?= APP_URL ?>/schede_admin.php?user_id=<?= $userId ?>" class="btn btn-outline">Aggiorna</a>
    </form>
</div>

<?php if ($utenteSel): ?>
<div class="card mb-6">
    <div class="card-title mb-6">Schede di <?= sanitize($utenteSel['nome'] . ' ' . $utenteSel['cognome']) ?></div>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:10px;margin-bottom:20px">
        <?php for ($g = 1; $g <= 7; $g++):
            $sGiorno = null;
            foreach ($schede as $s) {
                if ((int)$s['giorno_settimana'] === $g) { $sGiorno = $s; break; }
            }
        ?>
        <a href="<?= $sGiorno ? APP_URL . '/schede_admin.php?scheda_id=' . $sGiorno['id'] : '#' ?>" style="text-decoration:none">
            <div style="padding:12px;border-radius:var(--radius-md);border:1px solid var(--border);background:var(--bg-3);text-align:center">
                <div style="font-size:11px;color:var(--text-3);font-weight:700"><?= substr($giorni[$g], 0, 3) ?></div>
                <div style="margin-top:6px;font-size:12px;font-weight:600;color:<?= $sGiorno ? 'var(--accent)' : 'var(--text-3)' ?>">
                    <?= $sGiorno ? sanitize($sGiorno['gruppo_muscolare']) : '—' ?>
                </div>
            </div>
        </a>
        <?php endfor; ?>
    </div>

    <form method="POST" class="mb-6">
        <input type="hidden" name="action" value="crea_scheda">
        <input type="hidden" name="user_id" value="<?= $userId ?>">
        <div class="card-title mb-4">Nuova scheda giornaliera</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px">
            <div class="form-group">
                <label>Giorno</label>
                <select name="giorno_settimana" class="form-control" required>
                    <?php for ($g = 1; $g <= 7; $g++): ?>
                    <option value="<?= $g ?>"><?= $giorni[$g] ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Gruppo muscolare</label>
                <input type="text" name="gruppo_muscolare" class="form-control" placeholder="Es. Petto e tricipiti" required>
            </div>
            <div class="form-group">
                <label>Nome scheda</label>
                <input type="text" name="nome" class="form-control" value="La mia scheda">
            </div>
        </div>
        <button type="submit" class="btn btn-primary mt-4"><i data-lucide="plus"></i> Crea scheda</button>
    </form>
</div>

<?php if ($scheda): ?>
<div class="card">
    <div class="flex justify-between items-center mb-6">
        <div>
            <div class="card-title"><?= $giorni[(int)$scheda['giorno_settimana']] ?> — <?= sanitize($scheda['gruppo_muscolare']) ?></div>
            <div class="text-sm text-muted"><?= sanitize($scheda['scheda_nome'] ?? $scheda['nome'] ?? '') ?> · <?= sanitize(($scheda['utente_nome'] ?? '') . ' ' . ($scheda['cognome'] ?? '')) ?></div>
        </div>
        <a href="<?= APP_URL ?>/scheda.php?giorno=<?= (int)$scheda['giorno_settimana'] ?>" class="btn btn-outline btn-sm">Vedi come utente</a>
    </div>

    <?php if (empty($esercizi)): ?>
    <p class="text-muted mb-6">Nessun esercizio in questa scheda.</p>
    <?php else: ?>
    <div class="table-wrapper mb-6">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Esercizio</th>
                    <th>Serie</th>
                    <th>Rip.</th>
                    <th>Rec.</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($esercizi as $i => $e): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><strong><?= sanitize($e['nome_esercizio']) ?></strong></td>
                    <td><?= (int)$e['serie'] ?></td>
                    <td><?= sanitize($e['ripetizioni']) ?></td>
                    <td><?= (int)$e['recupero_sec'] ?>s</td>
                    <td>
                        <form method="POST" onsubmit="return confirm('Rimuovere esercizio?')">
                            <input type="hidden" name="action" value="elimina_esercizio">
                            <input type="hidden" name="scheda_id" value="<?= $schedaId ?>">
                            <input type="hidden" name="esercizio_id" value="<?= $e['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">×</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="action" value="aggiungi_esercizio">
        <input type="hidden" name="scheda_id" value="<?= $schedaId ?>">
        <div class="card-title mb-4">Aggiungi esercizio</div>
        <div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr auto;gap:12px;align-items:flex-end">
            <div class="form-group" style="margin:0">
                <label>Nome</label>
                <input type="text" name="nome_esercizio" class="form-control" required>
            </div>
            <div class="form-group" style="margin:0">
                <label>Serie</label>
                <input type="number" name="serie" class="form-control" value="3" min="1">
            </div>
            <div class="form-group" style="margin:0">
                <label>Ripetizioni</label>
                <input type="text" name="ripetizioni" class="form-control" value="10">
            </div>
            <div class="form-group" style="margin:0">
                <label>Recupero (s)</label>
                <input type="number" name="recupero_sec" class="form-control" value="60" min="0">
            </div>
            <button type="submit" class="btn btn-primary">Aggiungi</button>
        </div>
    </form>
</div>
<?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
