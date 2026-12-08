<div class="card">
    <p class="muted"><a href="<?= htmlspecialchars($base_url ?? '/') ?>posts">← All posts</a></p>
    <h1><?= htmlspecialchars($post->title ?? '') ?></h1>
    <p><?= htmlspecialchars($post->content ?? '') ?></p>
    <?php if (!empty($post->created_at)): ?>
        <p class="muted">Created <?= htmlspecialchars($post->created_at) ?></p>
    <?php endif; ?>
</div>
