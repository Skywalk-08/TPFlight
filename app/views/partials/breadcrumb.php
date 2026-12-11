<?php

declare(strict_types=1);

if (!isset($breadcrumbs) || !is_array($breadcrumbs) || $breadcrumbs === []) {
    return;
}
?>
<nav class="breadcrumb" aria-label="Fil d'Ariane">
    <ol>
        <?php $lastIndex = count($breadcrumbs) - 1; ?>
        <?php foreach ($breadcrumbs as $index => $crumb): ?>
            <?php
            $label = (string) ($crumb['label'] ?? '');
            $href = $crumb['href'] ?? null;
            $isCurrent = $index === $lastIndex || !is_string($href) || $href === '';
            ?>
            <li>
                <?php if ($isCurrent): ?>
                    <span aria-current="page"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
