<?php
require_once __DIR__ . '/bootstrap.php';
apiRequireLogin();

$data = apiInput();
if (($data['action'] ?? '') !== 'seleziona') {
    jsonResponse(['success' => false, 'message' => 'Azione non valida.']);
}

$id = (int)($data['id'] ?? 0);
if ($id <= 0) {
    jsonResponse(['success' => false, 'message' => 'Palestra non valida.']);
}

$db = db();
$stmt = $db->prepare('SELECT id FROM palestre WHERE id = ? AND attiva = 1');
$stmt->execute([$id]);
if (!$stmt->fetch()) {
    jsonResponse(['success' => false, 'message' => 'Palestra non trovata.']);
}

$db->prepare('UPDATE users SET palestra_id = ? WHERE id = ?')->execute([$id, $_SESSION['user_id']]);
jsonResponse(['success' => true, 'message' => 'Palestra selezionata!']);
