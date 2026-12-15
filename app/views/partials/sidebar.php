<?php
$roleLabels = [
    'admin' => 'Administrateur',
    'secretaire' => 'Secrétaire',
    'praticien' => 'Praticien',
    'client' => 'Espace client',
];
$dashboardPaths = [
    'admin' => '/admin/dashboard',
    'secretaire' => '/secretaire/dashboard',
    'praticien' => '/praticien/dashboard',
    'client' => '/clients/dashboard',
];
$sidebarRole = isset($sidebarRole) && isset($roleLabels[$sidebarRole]) ? $sidebarRole : 'client';
$activeNav = isset($activeNav) ? $activeNav : '';
$navigationItems = [
    ['key' => 'dashboard', 'label' => 'Tableau de bord', 'href' => $dashboardPaths[$sidebarRole]],
    ['key' => 'profile', 'label' => 'Mon profil', 'href' => '/profile'],
];
if ($sidebarRole !== 'client') {
    $navigationItems[] = ['key' => 'clients', 'label' => 'Clients', 'href' => '/clients'];
    $navigationItems[] = ['key' => 'corbeille', 'label' => 'Corbeille', 'href' => '/corbeille'];
}
if ($sidebarRole === 'admin') {
    $navigationItems[] = ['key' => 'audit-log', 'label' => 'Journal des actions', 'href' => '/admin/journal'];
}
$navigationItems[] = ['key' => 'appointments', 'label' => $sidebarRole === 'client' ? 'Mes rendez-vous' : 'Rendez-vous', 'href' => '/rendez-vous'];
if ($sidebarRole === 'client') {
    $navigationItems[] = ['key' => 'booking', 'label' => 'Demander un rendez-vous', 'href' => '/rendez-vous/booking'];
}
$navigationItems[] = ['key' => 'services', 'label' => 'Services', 'href' => '/services'];
$navigationItems[] = ['key' => 'logout', 'label' => 'Déconnexion', 'href' => '/auth/logout'];
?>
<aside class="app-sidebar">
    <a class="sidebar-brand" href="<?= htmlspecialchars($dashboardPaths[$sidebarRole], ENT_QUOTES, 'UTF-8') ?>">
        <span class="brand-mark" aria-hidden="true">+</span>
        <span>Cabinet<br><strong>dentaire</strong></span>
    </a>
    <div class="sidebar-section-label">MENU</div>
    <nav class="sidebar-nav" aria-label="Navigation principale">
        <?php foreach ($navigationItems as $item): ?>
            <a data-key="<?= htmlspecialchars($item['key'], ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>" class="<?= $activeNav === $item['key'] ? 'active' : '' ?>" <?= $activeNav === $item['key'] ? 'aria-current="page"' : '' ?>>
                <span class="nav-indicator" aria-hidden="true"></span>
                <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-account">
        <span class="account-avatar" aria-hidden="true"><?= htmlspecialchars(strtoupper(substr($roleLabels[$sidebarRole], 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
        <span class="account-role"><?= htmlspecialchars($roleLabels[$sidebarRole], ENT_QUOTES, 'UTF-8') ?></span>
        <a class="logout-link" href="/auth/logout">Déconnexion</a>
    </div>
</aside>
