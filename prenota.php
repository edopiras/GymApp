<?php
$titoloPagina = 'Prenota';
require_once __DIR__ . '/auth.php';
requireLogin();
$user = getCurrentUser();
$db = db();

$data = $_GET['data'] ?? date('Y-m-d');
$errore = '';
$successo = '';

// Gestione POST prenotazione
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fascia_id = (int)($_POST['fascia_id'] ?? 0);
    $data_pren = sanitize($_POST['data'] ?? '');
    $user_id   = $user['id'];

    if (!$fascia_id || !$data_pren) {
        $errore = 'Seleziona una fascia oraria e una data.';
    } elseif (strtotime($data_pren) < strtotime(date('Y-m-d'))) {
        $errore = 'Non puoi prenotare date passate.';
    } elseif ($user['ingressi_rimanenti'] <= 0) {
        $errore = 'Non hai ingressi disponibili. Acquista un abbonamento!';
    } else {
        // Controlla posti disponibili
        $stmtCap = $db->prepare("SELECT capienza FROM fasce_orarie WHERE id = ?");
        $stmtCap->execute([$fascia_id]);
        $fascia = $stmtCap->fetch();

        $stmtOcc = $db->prepare("SELECT COUNT(*) FROM prenotazioni WHERE fascia_id = ? AND data = ? AND stato = 'attiva'");
        $stmtOcc->execute([$fascia_id, $data_pren]);
        $occupati = $stmtOcc->fetchColumn();

        if ($occupati >= $fascia['capienza']) {
            $errore = 'Spiacente, questa fascia è al completo!';
        } else {
            // Controlla prenotazione duplicata
            $stmtDup = $db->prepare("SELECT id FROM prenotazioni WHERE user_id = ? AND fascia_id = ? AND data = ? AND stato = 'attiva'");
            $stmtDup->execute([$user_id, $fascia_id, $data_pren]);
            if ($stmtDup->fetch()) {
                $errore = 'Hai già una prenotazione per questa fascia.';
            } else {
                // Crea prenotazione
                $qr = bin2hex(random_bytes(16));
                $stmtP = $db->prepare("INSERT INTO prenotazioni (user_id, palestra_id, fascia_id, data, qr_code) VALUES (?, ?, ?, ?, ?)");
                $stmtP->execute([$user_id, $user['palestra_id'], $fascia_id, $data_pren, $qr]);
                // Scala ingresso
                $db->prepare("UPDATE users SET ingressi_rimanenti = ingressi_rimanenti - 1 WHERE id = ?")->execute([$user_id]);
                $successo = 'Prenotazione confermata! ✅ Un ingresso scalato.';
                $user = getCurrentUser();
            }
        }
    }
}

// Palestra selezionata
if (!$user['palestra_id']) {
    header('Location: ' . APP_URL . '/palestre.php?msg=scegli');
    exit;
}

// Fasce orarie disponibili per data
$giornoNum = (int)date('N', strtotime($data));
$stmtFasce = $db->prepare("
    SELECT f.*, 
           (SELECT COUNT(*) FROM prenotazioni p2 WHERE p2.fascia_id = f.id AND p2.data = ? AND p2.stato = 'attiva') AS occupati
    FROM fasce_orarie f
    WHERE f.palestra_id = ? AND f.attiva = 1
    ORDER BY f.ora_inizio
");
$stmtFasce->execute([$data, $user['palestra_id']]);
$fasce = $stmtFasce->fetchAll();

// Palestra info
$stmtPal = $db->prepare("SELECT * FROM palestre WHERE id = ?");
$stmtPal->execute([$user['palestra_id']]);
$palestra = $stmtPal->fetch();

require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div class="page-title">Prenota <span>Fascia Oraria</span></div>
    <div class="page-subtitle"><?= sanitize($palestra['nome'] ?? '') ?> · <?= sanitize($palestra['indirizzo'] ?? '') ?></div>
</div>

<?php if ($errore): ?>
    <div class="alert alert-danger"><i data-lucide="alert-circle"></i> <?= htmlspecialchars($errore) ?></div>
<?php endif; ?>
<?php if ($successo): ?>
    <div class="alert alert-success"><i data-lucide="check-circle"></i> <?= htmlspecialchars($successo) ?></div>
<?php endif; ?>

<!-- Ingressi rimanenti -->
<?php if ($user['ingressi_rimanenti'] == 0): ?>
<div class="alert alert-danger">
    <i data-lucide="ticket-x"></i>
    <div>
        <strong>Nessun ingresso disponibile!</strong><br>
        <a href="<?= APP_URL ?>/abbonamenti.php" style="color:inherit;text-decoration:underline">Acquista un abbonamento</a> per prenotare.
    </div>
</div>
<?php elseif ($user['ingressi_rimanenti'] <= 3): ?>
<div class="alert alert-warning">
    <i data-lucide="alert-triangle"></i>
    Attenzione: hai solo <strong><?= $user['ingressi_rimanenti'] ?></strong> ingressi rimanenti.
</div>
<?php endif; ?>

<form method="POST" action="">
    <!-- Seleziona data -->
    <div class="card mb-6">
        <div class="card-title">Seleziona Data</div>
        <div style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
            <div class="form-group" style="flex:1;min-width:200px;margin:0">
                <input type="date" name="data" id="data-picker" class="form-control"
                    value="<?= htmlspecialchars($data) ?>"
                    min="<?= date('Y-m-d') ?>"
                    max="<?= date('Y-m-d', strtotime('+14 days')) ?>"
                    onchange="this.form.submit()">
            </div>
            <div class="text-muted text-sm" style="padding-bottom:10px">
                <?= date('l d F Y', strtotime($data)) ?>
            </div>
        </div>
    </div>

    <!-- Fasce orarie -->
    <div class="card mb-6">
        <div class="card-title">Scegli Fascia Oraria</div>

        <?php if (empty($fasce)): ?>
            <div style="text-align:center;padding:32px;color:var(--text-3)">Nessuna fascia disponibile per questa data.</div>
        <?php else: ?>
        <div class="fasce-grid">
            <?php foreach ($fasce as $f):
                $posti_rimasti = max(0, $f['capienza'] - $f['occupati']);
                $piena = $posti_rimasti === 0;
                $ora_inizio = substr($f['ora_inizio'], 0, 5);
                $ora_fine   = substr($f['ora_fine'], 0, 5);
            ?>
            <label class="fascia-card <?= $piena ? 'fascia-piena' : '' ?>" style="cursor:<?= $piena ? 'not-allowed' : 'pointer' ?>">
                <input type="radio" name="fascia_id" value="<?= $f['id'] ?>" <?= $piena ? 'disabled' : '' ?>
                    style="display:none" onchange="markSelected(this)">
                <div class="fascia-ora"><?= $ora_inizio ?></div>
                <div style="font-size:11px;color:var(--text-3)">→ <?= $ora_fine ?></div>
                <div class="fascia-posti" style="margin-top:8px">
                    <?php if ($piena): ?>
                        <span style="color:var(--danger);font-size:11px;font-weight:700">PIENO</span>
                    <?php else: ?>
                        <span style="color:<?= $posti_rimasti <= 3 ? 'var(--warning)' : 'var(--success)' ?>;font-size:11px;font-weight:700">
                            <?= $posti_rimasti ?> posti
                        </span>
                    <?php endif; ?>
                </div>
            </label>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <input type="hidden" name="data" value="<?= htmlspecialchars($data) ?>">

    <div style="display:flex;gap:12px;align-items:center">
        <button type="submit" class="btn btn-primary btn-lg" <?= $user['ingressi_rimanenti'] <= 0 ? 'disabled' : '' ?>>
            <i data-lucide="calendar-plus"></i> Conferma prenotazione
        </button>
        <span class="text-sm text-muted">
            Ingressi rimanenti: <strong style="color:var(--accent)"><?= $user['ingressi_rimanenti'] ?></strong>
        </span>
    </div>
</form>

<script>
function markSelected(radio) {
    document.querySelectorAll('.fascia-card').forEach(c => c.classList.remove('fascia-selected'));
    radio.closest('.fascia-card').classList.add('fascia-selected');
}
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
