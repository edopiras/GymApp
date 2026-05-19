<?php
require_once __DIR__ . '/bootstrap.php';
apiRequireLogin();

$data = apiInput();
if (($data['action'] ?? '') !== 'acquista') {
    jsonResponse(['success' => false, 'message' => 'Azione non valida.']);
}

$id = (int)($data['id'] ?? 0);
$userId = (int)$_SESSION['user_id'];
$db = db();

$stmt = $db->prepare('SELECT * FROM abbonamenti WHERE id = ? AND attivo = 1');
$stmt->execute([$id]);
$abb = $stmt->fetch();
if (!$abb) {
    jsonResponse(['success' => false, 'message' => 'Abbonamento non trovato.']);
}

$ingressi = (int)$abb['ingressi_inclusi'];
$aggiunti = $ingressi >= 999 ? 999 : $ingressi;
$scadenza = date('Y-m-d', strtotime('+' . (int)$abb['durata_giorni'] . ' days'));

$db->prepare("UPDATE acquisti_abbonamenti SET stato = 'scaduto' WHERE user_id = ? AND stato = 'attivo'")
   ->execute([$userId]);

$db->prepare('INSERT INTO acquisti_abbonamenti (user_id, abbonamento_id, data_scadenza, prezzo_pagato, stato) VALUES (?, ?, ?, ?, ?)')
   ->execute([$userId, $id, $scadenza, $abb['prezzo'], 'attivo']);

$db->prepare('UPDATE users SET ingressi_rimanenti = ingressi_rimanenti + ?, ingressi_totali = ingressi_totali + ? WHERE id = ?')
   ->execute([$aggiunti, $aggiunti, $userId]);

jsonResponse([
    'success'  => true,
    'message'  => 'Abbonamento acquistato!',
    'ingressi' => $aggiunti,
]);
