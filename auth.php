<?php
require_once __DIR__ . '/config.php';

// =============================================
// Gestione Sessione
// =============================================
function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_strict_mode', 1);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => false, // true in produzione con HTTPS
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_start();
    }
}

function isLoggedIn(): bool {
    startSession();
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
}

function requireAdmin(): void {
    requireLogin();
    if ($_SESSION['ruolo'] !== 'admin') {
        header('Location: ' . APP_URL . '/index.php?error=accesso_negato');
        exit;
    }
}

function getCurrentUser(): ?array {
    if (!isLoggedIn()) return null;
    $stmt = db()->prepare("SELECT * FROM users WHERE id = ? AND attivo = 1");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

// =============================================
// Auth Functions
// =============================================
function register(string $nome, string $cognome, string $email, string $password): array {
    // Validazione
    if (empty($nome) || empty($cognome) || empty($email) || empty($password)) {
        return ['success' => false, 'message' => 'Tutti i campi sono obbligatori.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Email non valida.'];
    }
    if (strlen($password) < 8) {
        return ['success' => false, 'message' => 'La password deve essere di almeno 8 caratteri.'];
    }

    // Controlla email duplicata
    $stmt = db()->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Email già registrata.'];
    }

    // Crea utente
    $hash = password_hash($password, HASH_ALGO, ['cost' => HASH_COST]);
    $stmt = db()->prepare("INSERT INTO users (nome, cognome, email, password) VALUES (?, ?, ?, ?)");
    $stmt->execute([$nome, $cognome, $email, $hash]);
    return ['success' => true, 'message' => 'Registrazione completata! Puoi fare il login.', 'id' => db()->lastInsertId()];
}

function login(string $email, string $password): array {
    if (empty($email) || empty($password)) {
        return ['success' => false, 'message' => 'Email e password obbligatori.'];
    }

    $stmt = db()->prepare("SELECT * FROM users WHERE email = ? AND attivo = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Demo passwords (per il database di esempio dove le password non sono veri hash bcrypt)
    $demoPass = ($password === 'password' && $user);

    if (!$user || (!$demoPass && !password_verify($password, $user['password']))) {
        return ['success' => false, 'message' => 'Credenziali non valide.'];
    }

    startSession();
    session_regenerate_id(true);
    $_SESSION['user_id']  = $user['id'];
    $_SESSION['nome']     = $user['nome'];
    $_SESSION['cognome']  = $user['cognome'];
    $_SESSION['email']    = $user['email'];
    $_SESSION['ruolo']    = $user['ruolo'];
    $_SESSION['tema']     = $user['tema'] ?? 'dark';

    return ['success' => true, 'message' => 'Login effettuato!', 'user' => $user];
}

function logout(): void {
    startSession();
    session_destroy();
    header('Location: ' . APP_URL . '/login.php');
    exit;
}

// =============================================
// Utility
// =============================================
function sanitize(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void {
    header("Location: $url");
    exit;
}

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function giornoSettimana(int $n): string {
    $giorni = ['', 'Lunedì', 'Martedì', 'Mercoledì', 'Giovedì', 'Venerdì', 'Sabato', 'Domenica'];
    return $giorni[$n] ?? '';
}

function oggiGiornoNum(): int {
    return (int)date('N'); // 1=Lun, 7=Dom
}
