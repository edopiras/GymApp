<?php
$titoloPagina = 'Palestre';
require_once __DIR__ . '/auth.php';
requireLogin();
$user = getCurrentUser();
$db = db();

$cerca = sanitize($_GET['cerca'] ?? '');
$msg = $_GET['msg'] ?? '';

$sql = "SELECT p.*, 
        (SELECT COUNT(*) FROM fasce_orarie f WHERE f.palestra_id = p.id AND f.attiva = 1) AS num_fasce
        FROM palestre p WHERE p.attiva = 1";
$params = [];
if ($cerca) {
    $sql .= " AND (p.nome LIKE ? OR p.indirizzo LIKE ? OR p.citta LIKE ?)";
    $params = ["%$cerca%", "%$cerca%", "%$cerca%"];
}
$sql .= " ORDER BY p.nome";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$palestre = $stmt->fetchAll();

require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div class="page-title">Trova <span>Palestra</span></div>
    <div class="page-subtitle">Seleziona la tua palestra di riferimento</div>
</div>

<?php if ($msg === 'scegli'): ?>
<div class="alert alert-warning mb-6">
    <i data-lucide="alert-circle"></i>
    Devi selezionare una palestra prima di poter prenotare!
</div>
<?php endif; ?>

<!-- Barra ricerca -->
<form method="GET" class="card mb-6">
    <div style="display:flex;gap:12px">
        <input type="text" name="cerca" class="form-control" placeholder="🔍 Cerca per nome, indirizzo, città..."
            value="<?= htmlspecialchars($cerca) ?>" style="flex:1">
        <button type="submit" class="btn btn-primary">
            <i data-lucide="search"></i> Cerca
        </button>
        <?php if ($cerca): ?>
        <a href="<?= APP_URL ?>/palestre.php" class="btn btn-outline">Reset</a>
        <?php endif; ?>
    </div>
</form>

<!-- Risultati -->
<?php if (empty($palestre)): ?>
<div class="card" style="text-align:center;padding:48px">
    <div style="font-size:48px;margin-bottom:16px">🔍</div>
    <div class="text-muted">Nessuna palestra trovata per "<?= htmlspecialchars($cerca) ?>"</div>
</div>
<?php else: ?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px">
    <?php foreach ($palestre as $p):
        $isMia = $p['id'] == $user['palestra_id'];
    ?>
    <div class="palestra-card <?= $isMia ? 'selected' : '' ?>">
        <?php if ($isMia): ?>
        <div class="selected-badge">✅ La mia palestra</div>
        <?php endif; ?>

        <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:17px;margin-bottom:8px;color:var(--text)">
            <?= sanitize($p['nome']) ?>
        </div>

        <div class="text-sm text-muted" style="display:flex;gap:6px;align-items:center;margin-bottom:6px">
            <i data-lucide="map-pin" style="width:14px;height:14px;flex-shrink:0"></i>
            <?= sanitize($p['indirizzo']) ?>, <?= sanitize($p['citta']) ?>
        </div>

        <?php if ($p['telefono']): ?>
        <div class="text-sm text-muted" style="display:flex;gap:6px;align-items:center;margin-bottom:6px">
            <i data-lucide="phone" style="width:14px;height:14px;flex-shrink:0"></i>
            <?= sanitize($p['telefono']) ?>
        </div>
        <?php endif; ?>

        <div class="text-sm text-muted" style="display:flex;gap:6px;align-items:center;margin-bottom:6px">
            <i data-lucide="clock" style="width:14px;height:14px;flex-shrink:0"></i>
            <?= substr($p['orario_apertura'],0,5) ?> – <?= substr($p['orario_chiusura'],0,5) ?>
        </div>

        <div class="text-sm text-muted" style="display:flex;gap:6px;align-items:center;margin-bottom:16px">
            <i data-lucide="calendar" style="width:14px;height:14px;flex-shrink:0"></i>
            <?= $p['num_fasce'] ?> fasce orarie disponibili
        </div>

        <?php if ($p['descrizione']): ?>
        <p style="font-size:13px;color:var(--text-3);margin-bottom:16px;line-height:1.5">
            <?= sanitize($p['descrizione']) ?>
        </p>
        <?php endif; ?>

        <?php if (!$isMia): ?>
        <button onclick="selezionaPalestra(<?= $p['id'] ?>)" class="btn btn-primary btn-block">
            <i data-lucide="check"></i> Seleziona questa palestra
        </button>
        <?php else: ?>
        <a href="<?= APP_URL ?>/prenota.php" class="btn btn-outline btn-block">
            <i data-lucide="calendar-plus"></i> Prenota una fascia
        </a>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
