<?php
$titoloPagina = 'Abbonamenti';
require_once __DIR__ . '/auth.php';
requireLogin();
$user = getCurrentUser();
$db = db();

$abbonamenti = $db->query("SELECT * FROM abbonamenti WHERE attivo = 1 ORDER BY prezzo ASC")->fetchAll();

// Abbonamento attivo
$stmtAtt = $db->prepare("
    SELECT aa.*, a.nome AS abb_nome, a.tipo FROM acquisti_abbonamenti aa
    JOIN abbonamenti a ON aa.abbonamento_id = a.id
    WHERE aa.user_id = ? AND aa.stato = 'attivo' AND aa.data_scadenza >= CURDATE()
    ORDER BY aa.data_scadenza DESC LIMIT 1
");
$stmtAtt->execute([$user['id']]);
$abbAttivo = $stmtAtt->fetch();

// Storico acquisti
$stmtSt = $db->prepare("
    SELECT aa.*, a.nome AS abb_nome FROM acquisti_abbonamenti aa
    JOIN abbonamenti a ON aa.abbonamento_id = a.id
    WHERE aa.user_id = ?
    ORDER BY aa.data_acquisto DESC LIMIT 10
");
$stmtSt->execute([$user['id']]);
$storico = $stmtSt->fetchAll();

require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div class="page-title">Abbonamenti <span>& Pacchetti</span></div>
    <div class="page-subtitle">Scegli il piano più adatto a te</div>
</div>

<!-- Stato attuale -->
<div class="card mb-6" style="background:linear-gradient(135deg,var(--bg-3),var(--bg-2))">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px">
        <div>
            <div class="card-title">Il tuo piano attuale</div>
            <?php if ($abbAttivo): ?>
            <div style="font-family:'Bebas Neue',sans-serif;font-size:28px;color:var(--success);letter-spacing:2px">
                <?= sanitize($abbAttivo['abb_nome']) ?>
            </div>
            <div class="text-sm text-muted mt-4">
                Scade il <?= date('d/m/Y', strtotime($abbAttivo['data_scadenza'])) ?>
            </div>
            <?php else: ?>
            <div style="font-size:15px;color:var(--text-3);margin-top:8px">Nessun abbonamento attivo</div>
            <?php endif; ?>
        </div>
        <div style="text-align:right">
            <div class="stat-label">Ingressi rimasti</div>
            <div style="font-family:'Bebas Neue',sans-serif;font-size:48px;color:var(--accent);line-height:1">
                <?= $user['ingressi_rimanenti'] ?>
            </div>
            <div class="text-xs text-muted">/ <?= $user['ingressi_totali'] ?> totali</div>
        </div>
    </div>
</div>

<!-- Piani disponibili -->
<div class="abbonamenti-grid">
    <?php foreach ($abbonamenti as $a):
        $color = $a['colore'] ?? '#6366f1';
    ?>
    <div class="abbonamento-card <?= $a['popolare'] ? 'popolare' : '' ?>">
        <?php if ($a['popolare']): ?>
        <div class="badge-popolare">⭐ PIÙ SCELTO</div>
        <?php endif; ?>

        <div style="width:40px;height:4px;border-radius:2px;background:<?= htmlspecialchars($color) ?>;margin:0 auto 16px"></div>

        <div class="abb-nome"><?= sanitize($a['nome']) ?></div>

        <div class="abb-prezzo" style="color:<?= htmlspecialchars($color) ?>">
            <span>€</span><?= number_format($a['prezzo'], 2, ',', '.') ?>
        </div>

        <div class="abb-desc"><?= sanitize($a['descrizione'] ?? '') ?></div>

        <div style="margin-bottom:20px">
            <?php if ($a['ingressi_inclusi'] >= 999): ?>
            <div class="badge badge-success" style="margin:4px auto;display:inline-flex">
                ♾️ Ingressi illimitati
            </div>
            <?php else: ?>
            <div class="badge badge-accent" style="margin:4px auto;display:inline-flex">
                🎟️ <?= $a['ingressi_inclusi'] ?> ingressi
            </div>
            <?php endif; ?>
            <br>
            <span class="text-xs text-muted">Durata: <?= $a['durata_giorni'] ?> giorni</span>
        </div>

        <button onclick="acquistaAbbonamento(<?= $a['id'] ?>, '<?= addslashes(sanitize($a['nome'])) ?>', '<?= number_format($a['prezzo'], 2, ',', '.') ?>')"
                class="btn btn-block"
                style="background:<?= htmlspecialchars($color) ?>20;color:<?= htmlspecialchars($color) ?>;border:1px solid <?= htmlspecialchars($color) ?>40">
            <i data-lucide="shopping-cart"></i> Acquista
        </button>
    </div>
    <?php endforeach; ?>
</div>

<!-- Storico -->
<?php if (!empty($storico)): ?>
<div class="card mt-6">
    <div class="card-title mb-6">📋 Storico acquisti</div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Abbonamento</th>
                    <th>Data acquisto</th>
                    <th>Scadenza</th>
                    <th>Pagato</th>
                    <th>Stato</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($storico as $s): ?>
                <tr>
                    <td><strong><?= sanitize($s['abb_nome']) ?></strong></td>
                    <td><?= date('d/m/Y', strtotime($s['data_acquisto'])) ?></td>
                    <td><?= $s['data_scadenza'] ? date('d/m/Y', strtotime($s['data_scadenza'])) : '—' ?></td>
                    <td>€<?= number_format($s['prezzo_pagato'], 2) ?></td>
                    <td>
                        <span class="badge badge-<?= $s['stato'] === 'attivo' ? 'success' : 'info' ?>">
                            <?= ucfirst($s['stato']) ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
