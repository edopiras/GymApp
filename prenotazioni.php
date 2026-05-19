<?php
$titoloPagina = 'Le mie prenotazioni';
require_once __DIR__ . '/auth.php';
requireLogin();
$user = getCurrentUser();
$db = db();

$filtro = $_GET['filtro'] ?? 'tutte';
$condizione = '';
if ($filtro === 'attive')    $condizione = "AND p.stato = 'attiva' AND p.data >= CURDATE()";
if ($filtro === 'passate')   $condizione = "AND (p.stato = 'completata' OR p.data < CURDATE())";
if ($filtro === 'cancellate') $condizione = "AND p.stato = 'cancellata'";

$stmt = $db->prepare("
    SELECT p.*, f.ora_inizio, f.ora_fine, pl.nome AS palestra_nome
    FROM prenotazioni p
    JOIN fasce_orarie f ON p.fascia_id = f.id
    JOIN palestre pl ON p.palestra_id = pl.id
    WHERE p.user_id = ? $condizione
    ORDER BY p.data DESC, f.ora_inizio DESC
");
$stmt->execute([$user['id']]);
$prenotazioni = $stmt->fetchAll();

require_once __DIR__ . '/header.php';
?>

<div class="page-header flex justify-between items-center">
    <div>
        <div class="page-title">Le mie <span>Prenotazioni</span></div>
        <div class="page-subtitle"><?= count($prenotazioni) ?> prenotazioni trovate</div>
    </div>
    <a href="<?= APP_URL ?>/prenota.php" class="btn btn-primary">
        <i data-lucide="plus"></i> Nuova
    </a>
</div>

<!-- Filtri -->
<div style="display:flex;gap:8px;margin-bottom:24px;flex-wrap:wrap">
    <?php foreach (['tutte' => 'Tutte', 'attive' => 'Attive', 'passate' => 'Passate', 'cancellate' => 'Cancellate'] as $k => $v): ?>
    <a href="?filtro=<?= $k ?>" class="btn <?= $filtro === $k ? 'btn-primary' : 'btn-outline' ?> btn-sm"><?= $v ?></a>
    <?php endforeach; ?>
</div>

<div class="card">
    <?php if (empty($prenotazioni)): ?>
    <div style="text-align:center;padding:48px;color:var(--text-3)">
        <div style="font-size:48px;margin-bottom:16px">📭</div>
        <div style="font-size:16px;margin-bottom:16px">Nessuna prenotazione trovata</div>
        <a href="<?= APP_URL ?>/prenota.php" class="btn btn-primary">Prenota ora</a>
    </div>
    <?php else: ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Fascia oraria</th>
                    <th>Palestra</th>
                    <th>Stato</th>
                    <th>QR</th>
                    <th>Azioni</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($prenotazioni as $p):
                    $passata = strtotime($p['data']) < strtotime(date('Y-m-d'));
                ?>
                <tr>
                    <td>
                        <strong><?= date('d/m/Y', strtotime($p['data'])) ?></strong><br>
                        <span class="text-xs text-muted"><?= date('D', strtotime($p['data'])) ?></span>
                    </td>
                    <td>
                        <span style="font-family:'Bebas Neue',sans-serif;font-size:18px;color:var(--accent)">
                            <?= substr($p['ora_inizio'],0,5) ?>–<?= substr($p['ora_fine'],0,5) ?>
                        </span>
                    </td>
                    <td><?= sanitize($p['palestra_nome']) ?></td>
                    <td>
                        <?php
                        $stato = $p['stato'];
                        if ($stato === 'attiva' && $passata) $stato = 'completata';
                        $badgeClass = ['attiva' => 'success', 'cancellata' => 'danger', 'completata' => 'info'][$stato] ?? 'info';
                        $labels = ['attiva' => '✅ Attiva', 'cancellata' => '❌ Cancellata', 'completata' => '✔️ Completata'];
                        ?>
                        <span class="badge badge-<?= $badgeClass ?>"><?= $labels[$stato] ?? $stato ?></span>
                    </td>
                    <td>
                        <?php if ($p['stato'] === 'attiva' && !$passata && $p['qr_code']): ?>
                        <div class="qr-placeholder" title="QR: <?= $p['qr_code'] ?>">🔲</div>
                        <?php else: ?>
                        <span class="text-muted text-xs">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($p['stato'] === 'attiva' && !$passata): ?>
                        <button onclick="cancellaPrenotazione(<?= $p['id'] ?>)" class="btn btn-danger btn-sm">
                            <i data-lucide="x"></i> Cancella
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
