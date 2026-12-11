<div class="card">
    <h1>Posts</h1>
    <p class="muted">Loaded via ActiveRecord from SimplePdo (run <code>php runway migrate</code> if empty).</p>
    <?php if (empty($posts)): ?>
        <p>No posts yet.</p>
    <?php else: ?>
        <ul class="posts">
            <?php foreach ($posts as $post): ?>
                <li>
                    <a href="<?= htmlspecialchars($base_url ?? '/') ?>posts/<?= (int) $post->id ?>"><strong><?= htmlspecialchars($post->title) ?></strong></a>
                    <div class="muted">#<?= (int) $post->id ?><?php if (!empty($post->created_at)): ?> · <?= htmlspecialchars($post->created_at) ?><?php endif; ?></div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
