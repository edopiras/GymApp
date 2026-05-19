<?php
require_once __DIR__ . '/../auth.php';
startSession();

function apiInput(): array {
    $raw = file_get_contents('php://input');
    if ($raw !== false && $raw !== '') {
        $json = json_decode($raw, true);
        if (is_array($json)) {
            return $json;
        }
    }
    return $_POST;
}

function apiRequireLogin(): void {
    if (!isLoggedIn()) {
        jsonResponse(['success' => false, 'message' => 'Sessione scaduta. Effettua il login.'], 401);
    }
}
