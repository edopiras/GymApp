<?php
require_once __DIR__ . '/auth.php';
startSession();
$user = getCurrentUser();
$tema = $_SESSION['tema'] ?? 'dark';
$pagina = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="it" data-theme="<?= $tema ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?> - <?= $titoloPagina ?? 'Dashboard' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Syne:wght@400;600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;1,9..40,300&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/style.css">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
</head>
<body class="theme-<?= $tema ?>">

<div class="app-wrapper">
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-logo">
            <span class="logo-icon">💪</span>
            <span class="logo-text">GymApp</span>
        </div>

        <nav class="sidebar-nav">
            <a href="<?= APP_URL ?>/index.php" class="nav-item <?= $pagina === 'index' ? 'active' : '' ?>">
                <i data-lucide="layout-dashboard"></i>
                <span>Dashboard</span>
            </a>
            <a href="<?= APP_URL ?>/prenota.php" class="nav-item <?= $pagina === 'prenota' ? 'active' : '' ?>">
                <i data-lucide="calendar-plus"></i>
                <span>Prenota</span>
            </a>
            <a href="<?= APP_URL ?>/prenotazioni.php" class="nav-item <?= $pagina === 'prenotazioni' ? 'active' : '' ?>">
                <i data-lucide="calendar-check"></i>
                <span>Le mie prenotazioni</span>
            </a>
            <a href="<?= APP_URL ?>/scheda.php" class="nav-item <?= $pagina === 'scheda' ? 'active' : '' ?>">
                <i data-lucide="dumbbell"></i>
                <span>Scheda</span>
            </a>
            <a href="<?= APP_URL ?>/abbonamenti.php" class="nav-item <?= $pagina === 'abbonamenti' ? 'active' : '' ?>">
                <i data-lucide="credit-card"></i>
                <span>Abbonamenti</span>
            </a>
            <a href="<?= APP_URL ?>/palestre.php" class="nav-item <?= $pagina === 'palestre' ? 'active' : '' ?>">
                <i data-lucide="map-pin"></i>
                <span>Palestre</span>
            </a>

            <?php if (($user['ruolo'] ?? '') === 'admin'): ?>
            <div class="nav-divider">Admin</div>
            <a href="<?= APP_URL ?>/utenti.php" class="nav-item <?= $pagina === 'utenti' ? 'active' : '' ?>">
                <i data-lucide="users"></i>
                <span>Utenti</span>
            </a>
            <a href="<?= APP_URL ?>/schede_admin.php" class="nav-item <?= $pagina === 'schede_admin' ? 'active' : '' ?>">
                <i data-lucide="clipboard-list"></i>
                <span>Schede</span>
            </a>
            <a href="<?= APP_URL ?>/avvisi.php" class="nav-item <?= $pagina === 'avvisi' ? 'active' : '' ?>">
                <i data-lucide="bell"></i>
                <span>Avvisi</span>
            </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <a href="<?= APP_URL ?>/impostazioni.php" class="nav-item <?= $pagina === 'impostazioni' ? 'active' : '' ?>">
                <i data-lucide="settings"></i>
                <span>Impostazioni</span>
            </a>
            <a href="<?= APP_URL ?>/logout.php" class="nav-item nav-logout">
                <i data-lucide="log-out"></i>
                <span>Esci</span>
            </a>
        </div>
    </aside>

    <!-- OVERLAY MOBILE -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <!-- TOP BAR -->
        <header class="topbar">
            <button class="menu-btn" onclick="toggleSidebar()">
                <i data-lucide="menu"></i>
            </button>
            <div class="topbar-right">
                <button class="theme-toggle" onclick="toggleTheme()" title="Cambia tema">
                    <i data-lucide="<?= $tema === 'dark' ? 'sun' : 'moon' ?>"></i>
                </button>
                <div class="user-badge">
                    <div class="user-avatar"><?= strtoupper(substr($user['nome'] ?? 'U', 0, 1)) ?></div>
                    <span><?= sanitize($user['nome'] ?? '') ?></span>
                </div>
            </div>
        </header>

        <div class="page-content">
