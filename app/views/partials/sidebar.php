<?php
$t = isset($t) && is_array($t) ? $t : [];
$tr = static function (string $key, string $fallback) use ($t): string {
    return isset($t[$key]) && is_string($t[$key]) ? $t[$key] : $fallback;
};
$roleLabels = [
    'admin' => $tr('role.admin', 'Administrateur'),
    'secretaire' => $tr('role.secretaire', 'Secrétaire'),
    'praticien' => $tr('role.praticien', 'Praticien'),
    'client' => $tr('role.client', 'Espace client'),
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
    ['key' => 'dashboard', 'label' => $tr('nav.dashboard', 'Tableau de bord'), 'href' => $dashboardPaths[$sidebarRole]],
    ['key' => 'profile', 'label' => $tr('nav.profile', 'Mon profil'), 'href' => '/profile'],
];
if ($sidebarRole !== 'client') {
<<<<<<< Updated upstream
    $navigationItems[] = ['key' => 'clients', 'label' => 'Clients', 'href' => '/clients'];
    $navigationItems[] = ['key' => 'corbeille', 'label' => 'Corbeille', 'href' => '/corbeille'];
=======
    $navigationItems[] = ['key' => 'clients', 'label' => $tr('nav.clients', 'Clients'), 'href' => '/clients'];
>>>>>>> Stashed changes
}
if ($sidebarRole === 'admin') {
    $navigationItems[] = ['key' => 'audit-log', 'label' => $tr('nav.audit_log', 'Journal des actions'), 'href' => '/admin/journal'];
}
$navigationItems[] = ['key' => 'appointments', 'label' => $sidebarRole === 'client' ? $tr('nav.my_appointments', 'Mes rendez-vous') : $tr('nav.appointments', 'Rendez-vous'), 'href' => '/rendez-vous'];
if ($sidebarRole === 'client') {
    $navigationItems[] = ['key' => 'booking', 'label' => $tr('nav.booking', 'Demander un rendez-vous'), 'href' => '/rendez-vous/booking'];
}
$navigationItems[] = ['key' => 'services', 'label' => $tr('nav.services', 'Services'), 'href' => '/services'];
$navigationItems[] = ['key' => 'logout', 'label' => $tr('nav.logout', 'Déconnexion'), 'href' => '/auth/logout'];
?>
<aside class="app-sidebar">
    <a class="sidebar-brand" href="<?= htmlspecialchars($dashboardPaths[$sidebarRole], ENT_QUOTES, 'UTF-8') ?>">
        <span class="brand-mark" aria-hidden="true">+</span>
        <span><?= htmlspecialchars($tr('brand_top', 'Cabinet'), ENT_QUOTES, 'UTF-8') ?><br><strong><?= htmlspecialchars($tr('brand_bottom', 'dentaire'), ENT_QUOTES, 'UTF-8') ?></strong></span>
    </a>
    <div class="sidebar-section-label"><?= htmlspecialchars($tr('menu', 'MENU'), ENT_QUOTES, 'UTF-8') ?></div>
    <nav class="sidebar-nav" aria-label="<?= htmlspecialchars($tr('nav.main', 'Navigation principale'), ENT_QUOTES, 'UTF-8') ?>">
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
        <a class="logout-link" href="/auth/logout"><?= htmlspecialchars($tr('nav.logout', 'Déconnexion'), ENT_QUOTES, 'UTF-8') ?></a>
        <?php if (isset($notificationsEnabled) && !$notificationsEnabled): ?>
            <span class="account-notifications-off"><?= htmlspecialchars($tr('notifications.off', 'Notifications désactivées'), ENT_QUOTES, 'UTF-8') ?></span>
        <?php endif; ?>
    </div>
</aside>
