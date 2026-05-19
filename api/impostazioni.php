<?php
require_once __DIR__ . '/bootstrap.php';
apiRequireLogin();

$data = apiInput();
if (($data['action'] ?? '') !== 'tema') {
    jsonResponse(['success' => false, 'message' => 'Azione non valida.']);
}

$tema = ($data['tema'] ?? '') === 'light' ? 'light' : 'dark';
$userId = (int)$_SESSION['user_id'];

db()->prepare('UPDATE users SET tema = ? WHERE id = ?')->execute([$tema, $userId]);
$_SESSION['tema'] = $tema;

jsonResponse(['success' => true, 'tema' => $tema]);
