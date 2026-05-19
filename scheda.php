<?php
$titoloPagina = 'Scheda Allenamento';
require_once __DIR__ . '/auth.php';
requireLogin();
$user = getCurrentUser();
$db = db();

$oggiNum = oggiGiornoNum();
$giornoSelezionato = (int)($_GET['giorno'] ?? $oggiNum);
$giorni = ['', 'Lunedì', 'Martedì', 'Mercoledì', 'Giovedì', 'Venerdì', 'Sabato', 'Domenica'];

// Scheda per giorno selezionato
$stmtScheda = $db->prepare("SELECT * FROM schede_allenamento WHERE user_id = ? AND giorno_settimana = ? AND attiva = 1 LIMIT 1");
$stmtScheda->execute([$user['id'], $giornoSelezionato]);
$scheda = $stmtScheda->fetch();

$esercizi = [];
if ($scheda) {
    $stmtEs = $db->prepare("SELECT * FROM esercizi_scheda WHERE scheda_id = ? ORDER BY ordine");
    $stmtEs->execute([$scheda['id']]);
    $esercizi = $stmtEs->fetchAll();
}

require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div class="page-title">Scheda <span>Allenamento</span></div>
    <div class="page-subtitle"><?= $user['nome'] ?> · Settimana corrente</div>
</div>

<!-- TODAY BANNER -->
<div class="scheda-header">
    <div class="oggi-msg">OGGI HAI:</div>
    <?php
    $schedaOggi = null;
    if ($giornoSelezionato === $oggiNum && $scheda) {
        $schedaOggi = $scheda;
    } else {
        $stmtOg = $db->prepare("SELECT * FROM schede_allenamento WHERE user_id = ? AND giorno_settimana = ? AND attiva = 1 LIMIT 1");
        $stmtOg->execute([$user['id'], $oggiNum]);
        $schedaOggi = $stmtOg->fetch();
    }
    ?>
    <div class="oggi-allenamento">
        <?= $schedaOggi ? strtoupper(sanitize($schedaOggi['gruppo_muscolare'])) : 'RIPOSO 😴' ?>
    </div>
    <div style="margin-top:12px;color:var(--text-2);font-size:13px">
        <?= date('l d F Y') ?> · <?= $giorni[$oggiNum] ?>
    </div>
</div>

<!-- SELEZIONE GIORNO -->
<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:24px">
    <?php for ($g = 1; $g <= 7; $g++):
        $hasScheda = false;
        $stmtCheck = $db->prepare("SELECT id FROM schede_allenamento WHERE user_id = ? AND giorno_settimana = ? AND attiva = 1");
        $stmtCheck->execute([$user['id'], $g]);
        $hasScheda = (bool)$stmtCheck->fetch();
    ?>
    <a href="?giorno=<?= $g ?>"
       class="btn <?= $giornoSelezionato === $g ? 'btn-primary' : 'btn-outline' ?> btn-sm"
       style="position:relative">
        <?= substr($giorni[$g], 0, 3) ?>
        <?php if ($g === $oggiNum): ?>
        <span style="position:absolute;top:-4px;right:-4px;width:8px;height:8px;background:var(--accent);border-radius:50%"></span>
        <?php endif; ?>
        <?php if (!$hasScheda): ?>
        <span style="opacity:0.4;font-size:10px">·</span>
        <?php endif; ?>
    </a>
    <?php endfor; ?>
</div>

<!-- SCHEDA ESERCIZI -->
<?php if (!$scheda): ?>
<div class="card" style="text-align:center;padding:48px">
    <div style="font-size:48px;margin-bottom:16px">😴</div>
    <div style="font-size:18px;font-family:'Syne',sans-serif;font-weight:700;margin-bottom:8px">Giorno di riposo</div>
    <div class="text-muted text-sm">Nessuna scheda per <?= $giorni[$giornoSelezionato] ?></div>
    <?php if ($user['ruolo'] === 'admin'): ?>
    <a href="<?= APP_URL ?>/schede_admin.php?user_id=<?= $user['id'] ?>" class="btn btn-outline btn-sm mt-4">
        <i data-lucide="plus"></i> Aggiungi allenamento
    </a>
    <?php endif; ?>
</div>

<?php else: ?>
<div class="card">
    <div class="flex justify-between items-center mb-6">
        <div>
            <div class="card-title"><?= $giorni[$giornoSelezionato] ?></div>
            <div style="font-family:'Bebas Neue',sans-serif;font-size:24px;letter-spacing:2px;color:var(--text)">
                <?= strtoupper(sanitize($scheda['gruppo_muscolare'])) ?>
            </div>
        </div>
        <?php if ($user['ruolo'] === 'admin'): ?>
        <a href="<?= APP_URL ?>/schede_admin.php?scheda_id=<?= $scheda['id'] ?>" class="btn btn-outline btn-sm">
            <i data-lucide="edit-2"></i> Modifica
        </a>
        <?php endif; ?>
    </div>

    <?php if (empty($esercizi)): ?>
    <div class="text-center text-muted" style="padding:24px">Nessun esercizio inserito</div>
    <?php else: ?>

    <!-- Riepilogo -->
    <div style="display:flex;gap:16px;margin-bottom:20px;flex-wrap:wrap">
        <div class="badge badge-accent"><?= count($esercizi) ?> esercizi</div>
        <?php
        $totSerie = array_sum(array_column($esercizi, 'serie'));
        $tempoEst = array_sum(array_map(fn($e) => $e['serie'] * ($e['recupero_sec'] + 45), $esercizi));
        ?>
        <div class="badge badge-info"><?= $totSerie ?> serie totali</div>
        <div class="badge badge-warning">~<?= round($tempoEst / 60) ?> min stimati</div>
    </div>

    <?php foreach ($esercizi as $i => $e): ?>
    <div class="esercizio-row">
        <div class="esercizio-num"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></div>
        <div>
            <div class="esercizio-nome"><?= sanitize($e['nome_esercizio']) ?></div>
            <?php if ($e['note']): ?>
            <div style="font-size:12px;color:var(--text-3);margin-top:2px"><?= sanitize($e['note']) ?></div>
            <?php endif; ?>
        </div>
        <div class="esercizio-stat">
            <span class="esercizio-stat-label">Serie</span>
            <span class="esercizio-stat-val"><?= $e['serie'] ?></span>
        </div>
        <div class="esercizio-stat">
            <span class="esercizio-stat-label">Rip.</span>
            <span class="esercizio-stat-val"><?= sanitize($e['ripetizioni']) ?></span>
        </div>
        <div class="esercizio-stat">
            <span class="esercizio-stat-label">Rec.</span>
            <span class="esercizio-stat-val" style="font-size:13px"><?= $e['recupero_sec'] ?>s</span>
        </div>
    </div>
    <?php endforeach; ?>

    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Panoramica settimana -->
<div class="card mt-6">
    <div class="card-title mb-6">📅 Panoramica settimana</div>
    <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:8px;text-align:center">
        <?php for ($g = 1; $g <= 7; $g++):
            $stmtG = $db->prepare("SELECT * FROM schede_allenamento WHERE user_id = ? AND giorno_settimana = ? AND attiva = 1 LIMIT 1");
            $stmtG->execute([$user['id'], $g]);
            $sg = $stmtG->fetch();
            $isOggi = $g === $oggiNum;
            $isSelected = $g === $giornoSelezionato;
        ?>
        <a href="?giorno=<?= $g ?>" style="text-decoration:none">
            <div style="padding:10px 4px;border-radius:var(--radius-md);border:1px solid var(--border);
                background:<?= $isSelected ? 'var(--accent-dim)' : 'var(--bg-3)' ?>;
                border-color:<?= $isSelected ? 'var(--accent)' : ($isOggi ? 'rgba(232,255,58,0.3)' : 'var(--border)') ?>">
                <div style="font-size:10px;font-weight:700;letter-spacing:1px;color:var(--text-3);font-family:'Syne',sans-serif">
                    <?= substr($giorni[$g], 0, 3) ?>
                </div>
                <div style="margin-top:6px;font-size:10px;font-weight:600;color:<?= $sg ? 'var(--accent)' : 'var(--text-3)' ?>">
                    <?= $sg ? strtoupper(substr(sanitize($sg['gruppo_muscolare']), 0, 5)) : 'RIPOSO' ?>
                </div>
            </div>
        </a>
        <?php endfor; ?>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
