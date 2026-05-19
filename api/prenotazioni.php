<?php
require_once __DIR__ . '/bootstrap.php';
apiRequireLogin();

$data = apiInput();
if (($data['action'] ?? '') !== 'cancella') {
    jsonResponse(['success' => false, 'message' => 'Azione non valida.']);
}

$id = (int)($data['id'] ?? 0);
$userId = (int)$_SESSION['user_id'];
$db = db();

$stmt = $db->prepare("SELECT * FROM prenotazioni WHERE id = ? AND user_id = ? AND stato = 'attiva'");
$stmt->execute([$id, $userId]);
$pren = $stmt->fetch();
if (!$pren) {
    jsonResponse(['success' => false, 'message' => 'Prenotazione non trovata.']);
}

if (strtotime($pren['data']) < strtotime(date('Y-m-d'))) {
    jsonResponse(['success' => false, 'message' => 'Non puoi cancellare prenotazioni passate.']);
}

$db->prepare("UPDATE prenotazioni SET stato = 'cancellata' WHERE id = ?")->execute([$id]);
$db->prepare('UPDATE users SET ingressi_rimanenti = ingressi_rimanenti + 1 WHERE id = ?')->execute([$userId]);

jsonResponse(['success' => true, 'message' => 'Prenotazione cancellata.']);
