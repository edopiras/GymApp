<?php
$titoloPagina = 'Dashboard';
require_once __DIR__ . '/auth.php';
requireLogin();
$user = getCurrentUser();

$db = db();

// Prossime prenotazioni
$stmtPren = $db->prepare("
    SELECT p.*, f.ora_inizio, f.ora_fine, pl.nome AS palestra_nome
    FROM prenotazioni p
    JOIN fasce_orarie f ON p.fascia_id = f.id
    JOIN palestre pl ON p.palestra_id = pl.id
    WHERE p.user_id = ? AND p.stato = 'attiva' AND p.data >= CURDATE()
    ORDER BY p.data ASC, f.ora_inizio ASC
    LIMIT 5
");
$stmtPren->execute([$user['id']]);
$prenotazioni = $stmtPren->fetchAll();

// Avvisi
$stmtAv = $db->prepare("
    SELECT * FROM avvisi
    WHERE attivo = 1
      AND (palestra_id IS NULL OR palestra_id = ?)
      AND (data_inizio IS NULL OR data_inizio <= CURDATE())
      AND (data_fine IS NULL OR data_fine >= CURDATE())
    ORDER BY id DESC LIMIT 5
");
$stmtAv->execute([$user['palestra_id'] ?? 0]);
$avvisi = $stmtAv->fetchAll();

// Scheda di oggi
$oggi = oggiGiornoNum();
$stmtScheda = $db->prepare("SELECT * FROM schede_allenamento WHERE user_id = ? AND giorno_settimana = ? AND attiva = 1 LIMIT 1");
$stmtScheda->execute([$user['id'], $oggi]);
$schedaOggi = $stmtScheda->fetch();

// Abbonamento attivo
$stmtAbb = $db->prepare("
    SELECT a.nome, aa.data_scadenza FROM acquisti_abbonamenti aa
    JOIN abbonamenti a ON aa.abbonamento_id = a.id
    WHERE aa.user_id = ? AND aa.stato = 'attivo' AND aa.data_scadenza >= CURDATE()
    ORDER BY aa.data_scadenza DESC LIMIT 1
");
$stmtAbb->execute([$user['id']]);
$abbAttivo = $stmtAbb->fetch();

require_once __DIR__ . '/header.php';
?>

<!-- GREETING -->
<div class="greeting-banner">
    <div>
        <div style="font-size:12px;font-family:'Syne',sans-serif;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--text-3)">Benvenuto</div>
        <div class="greeting-name">Ciao, <span><?= sanitize($user['nome']) ?></span>!</div>
        <div class="greeting-sub">
            <?php
            $h = (int)date('H');
            if ($h < 12) echo '🌅 Buongiorno! Pronti per la sessione mattutina?';
            elseif ($h < 17) echo '☀️ Buon pomeriggio! È ora di allenarsi!';
            else echo '🌙 Buona sera! Un ultimo sforzo per oggi!';
            ?>
        </div>
    </div>
    <?php if ($schedaOggi): ?>
    <div style="text-align:right;flex-shrink:0">
        <div style="font-size:11px;font-family:'Syne',sans-serif;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--text-3)">Oggi alleni</div>
        <div style="font-family:'Bebas Neue',sans-serif;font-size:28px;color:var(--accent);letter-spacing:2px"><?= sanitize($schedaOggi['gruppo_muscolare']) ?></div>
        <a href="<?= APP_URL ?>/scheda.php" class="btn btn-primary btn-sm mt-4">
            <i data-lucide="dumbbell"></i> Vedi scheda
        </a>
    </div>
    <?php endif; ?>
</div>

<!-- STATS -->
<div class="stats-grid">
    <div class="stat-card accent">
        <div class="stat-icon"><i data-lucide="ticket"></i></div>
        <div class="stat-label">Ingressi rimanenti</div>
        <div class="stat-value" data-counter="<?= (int)$user['ingressi_rimanenti'] ?>"><?= (int)$user['ingressi_rimanenti'] ?></div>
        <?php if ($user['ingressi_totali'] > 0): ?>
        <div class="progress-bar">
            <div class="progress-fill" style="width:<?= min(100, round($user['ingressi_rimanenti'] / $user['ingressi_totali'] * 100)) ?>%"></div>
        </div>
        <div class="text-xs text-muted mt-4">di <?= $user['ingressi_totali'] ?> totali</div>
        <?php endif; ?>
    </div>

    <div class="stat-card success">
        <div class="stat-icon"><i data-lucide="calendar-check"></i></div>
        <div class="stat-label">Prenotazioni attive</div>
        <div class="stat-value" data-counter="<?= count($prenotazioni) ?>"><?= count($prenotazioni) ?></div>
    </div>

    <div class="stat-card warning">
        <div class="stat-icon"><i data-lucide="map-pin"></i></div>
        <div class="stat-label">La mia palestra</div>
        <?php
        if ($user['palestra_id']) {
            $stmtP = $db->prepare("SELECT nome FROM palestre WHERE id = ?");
            $stmtP->execute([$user['palestra_id']]);
            $pal = $stmtP->fetch();
            echo '<div style="font-family:\'Syne\',sans-serif;font-weight:700;font-size:16px;color:var(--warning);margin-top:8px">' . sanitize($pal['nome'] ?? '—') . '</div>';
        } else {
            echo '<div style="font-size:13px;color:var(--text-3);margin-top:8px">Non selezionata</div>';
            echo '<a href="' . APP_URL . '/palestre.php" class="btn btn-outline btn-sm mt-4">Scegli</a>';
        }
        ?>
    </div>

    <div class="stat-card <?= $abbAttivo ? 'success' : 'danger' ?>">
        <div class="stat-icon"><i data-lucide="credit-card"></i></div>
        <div class="stat-label">Abbonamento</div>
        <?php if ($abbAttivo): ?>
            <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:14px;color:var(--success);margin-top:8px"><?= sanitize($abbAttivo['nome']) ?></div>
            <div class="text-xs text-muted mt-4">Scade: <?= date('d/m/Y', strtotime($abbAttivo['data_scadenza'])) ?></div>
        <?php else: ?>
            <div style="font-size:13px;color:var(--text-3);margin-top:8px">Nessun abbonamento</div>
            <a href="<?= APP_URL ?>/abbonamenti.php" class="btn btn-outline btn-sm mt-4">Acquista</a>
        <?php endif; ?>
    </div>
</div>

<!-- ROW: Prenotazioni + Avvisi -->
<div class="two-col">

    <!-- Prossime prenotazioni -->
    <div class="card">
        <div class="flex items-center justify-between mb-6">
            <div class="card-title">📅 Prossime prenotazioni</div>
            <a href="<?= APP_URL ?>/prenota.php" class="btn btn-primary btn-sm">
                <i data-lucide="plus"></i> Prenota
            </a>
        </div>

        <?php if (empty($prenotazioni)): ?>
            <div style="text-align:center;padding:32px;color:var(--text-3)">
                <div style="font-size:40px;margin-bottom:12px">📭</div>
                <div>Nessuna prenotazione attiva</div>
                <a href="<?= APP_URL ?>/prenota.php" class="btn btn-outline btn-sm mt-4">Prenota ora</a>
            </div>
        <?php else: ?>
            <?php foreach ($prenotazioni as $p): ?>
            <div style="display:flex;align-items:center;gap:14px;padding:12px;border-radius:var(--radius-md);background:var(--bg-3);margin-bottom:8px">
                <div style="text-align:center;min-width:44px">
                    <div style="font-family:'Bebas Neue',sans-serif;font-size:22px;color:var(--accent);line-height:1"><?= date('d', strtotime($p['data'])) ?></div>
                    <div style="font-size:10px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:var(--text-3)"><?= strtoupper(substr(date('M', strtotime($p['data'])), 0, 3)) ?></div>
                </div>
                <div style="flex:1">
                    <div style="font-weight:500;font-size:14px"><?= sanitize($p['palestra_nome']) ?></div>
                    <div style="font-size:12px;color:var(--text-3)"><?= substr($p['ora_inizio'],0,5) ?>–<?= substr($p['ora_fine'],0,5) ?></div>
                </div>
                <button onclick="cancellaPrenotazione(<?= $p['id'] ?>)" class="btn btn-danger btn-sm">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <?php endforeach; ?>
            <a href="<?= APP_URL ?>/prenotazioni.php" class="btn btn-outline btn-block mt-4">Tutte le prenotazioni</a>
        <?php endif; ?>
    </div>

    <!-- Avvisi -->
    <div class="card">
        <div class="card-title mb-6">🔔 Avvisi dalla palestra</div>

        <?php if (empty($avvisi)): ?>
            <div style="text-align:center;padding:32px;color:var(--text-3)">
                <div style="font-size:40px;margin-bottom:12px">✅</div>
                <div>Nessun avviso attivo</div>
            </div>
        <?php else: ?>
            <?php foreach ($avvisi as $av): ?>
            <div class="avviso-card <?= sanitize($av['tipo']) ?>">
                <div class="avviso-icon"><?= $av['tipo'] === 'success' ? '🎉' : ($av['tipo'] === 'warning' ? '⚠️' : ($av['tipo'] === 'danger' ? '🚨' : 'ℹ️')) ?></div>
                <div>
                    <div class="avviso-title"><?= sanitize($av['titolo']) ?></div>
                    <div class="avviso-text"><?= sanitize($av['testo']) ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
