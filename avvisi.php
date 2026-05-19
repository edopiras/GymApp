<?php
$titoloPagina = 'Gestione Avvisi';
require_once __DIR__ . '/auth.php';
requireAdmin();
$user = getCurrentUser();
$db = db();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'crea') {
        $titolo = sanitize($_POST['titolo'] ?? '');
        $testo  = trim(strip_tags($_POST['testo'] ?? ''));
        $tipo   = in_array($_POST['tipo'] ?? '', ['info', 'warning', 'success', 'danger'], true) ? $_POST['tipo'] : 'info';
        $palestraId = ($_POST['palestra_id'] ?? '') !== '' ? (int)$_POST['palestra_id'] : null;
        $dataInizio = $_POST['data_inizio'] ?: null;
        $dataFine   = $_POST['data_fine'] ?: null;

        if ($titolo === '' || $testo === '') {
            $error = 'Titolo e testo sono obbligatori.';
        } else {
            $stmt = $db->prepare('INSERT INTO avvisi (palestra_id, titolo, testo, tipo, data_inizio, data_fine) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$palestraId, $titolo, $testo, $tipo, $dataInizio, $dataFine]);
            $success = 'Avviso creato.';
        }
    } elseif ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $db->prepare('UPDATE avvisi SET attivo = 1 - attivo WHERE id = ?')->execute([$id]);
        $success = 'Stato avviso aggiornato.';
    } elseif ($action === 'elimina') {
        $id = (int)($_POST['id'] ?? 0);
        $db->prepare('DELETE FROM avvisi WHERE id = ?')->execute([$id]);
        $success = 'Avviso eliminato.';
    }
}

$avvisi = $db->query('
    SELECT a.*, p.nome AS palestra_nome
    FROM avvisi a
    LEFT JOIN palestre p ON a.palestra_id = p.id
    ORDER BY a.id DESC
')->fetchAll();

$palestre = $db->query('SELECT id, nome FROM palestre WHERE attiva = 1 ORDER BY nome')->fetchAll();

require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div class="page-title">Gestione <span>Avvisi</span></div>
    <div class="page-subtitle">Comunicazioni per utenti e palestre</div>
</div>

<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<div class="card mb-6">
    <div class="card-title mb-6">Nuovo avviso</div>
    <form method="POST">
        <input type="hidden" name="action" value="crea">
        <div class="form-group">
            <label>Titolo</label>
            <input type="text" name="titolo" class="form-control" required>
        </div>
        <div class="form-group">
            <label>Testo</label>
            <textarea name="testo" class="form-control" rows="3" required></textarea>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px">
            <div class="form-group">
                <label>Tipo</label>
                <select name="tipo" class="form-control">
                    <option value="info">Info</option>
                    <option value="success">Successo</option>
                    <option value="warning">Avviso</option>
                    <option value="danger">Urgente</option>
                </select>
            </div>
            <div class="form-group">
                <label>Palestra (opzionale)</label>
                <select name="palestra_id" class="form-control">
                    <option value="">Tutte le palestre</option>
                    <?php foreach ($palestre as $p): ?>
                    <option value="<?= $p['id'] ?>"><?= sanitize($p['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Data inizio</label>
                <input type="date" name="data_inizio" class="form-control">
            </div>
            <div class="form-group">
                <label>Data fine</label>
                <input type="date" name="data_fine" class="form-control">
            </div>
        </div>
        <button type="submit" class="btn btn-primary mt-4"><i data-lucide="plus"></i> Pubblica avviso</button>
    </form>
</div>

<div class="card">
    <div class="card-title mb-6">Avvisi pubblicati</div>
    <?php if (empty($avvisi)): ?>
    <p class="text-muted">Nessun avviso presente.</p>
    <?php else: ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Titolo</th>
                    <th>Palestra</th>
                    <th>Tipo</th>
                    <th>Periodo</th>
                    <th>Stato</th>
                    <th>Azioni</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($avvisi as $a):
                    $anteprima = strlen($a['testo']) > 80 ? substr($a['testo'], 0, 80) . '…' : $a['testo'];
                ?>
                <tr>
                    <td><strong><?= sanitize($a['titolo']) ?></strong><br><span class="text-xs text-muted"><?= sanitize($anteprima) ?></span></td>
                    <td><?= $a['palestra_nome'] ? sanitize($a['palestra_nome']) : 'Globale' ?></td>
                    <td><span class="badge badge-<?= $a['tipo'] === 'danger' ? 'danger' : ($a['tipo'] === 'warning' ? 'warning' : ($a['tipo'] === 'success' ? 'success' : 'info')) ?>"><?= ucfirst($a['tipo']) ?></span></td>
                    <td class="text-sm">
                        <?= $a['data_inizio'] ? date('d/m/Y', strtotime($a['data_inizio'])) : '—' ?>
                        →
                        <?= $a['data_fine'] ? date('d/m/Y', strtotime($a['data_fine'])) : '—' ?>
                    </td>
                    <td><span class="badge badge-<?= $a['attivo'] ? 'success' : 'info' ?>"><?= $a['attivo'] ? 'Attivo' : 'Disattivo' ?></span></td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap">
                            <form method="POST">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                <button type="submit" class="btn btn-outline btn-sm"><?= $a['attivo'] ? 'Disattiva' : 'Attiva' ?></button>
                            </form>
                            <form method="POST" onsubmit="return confirm('Eliminare questo avviso?')">
                                <input type="hidden" name="action" value="elimina">
                                <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Elimina</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
