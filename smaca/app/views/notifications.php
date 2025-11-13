<?php require __DIR__ . '/layout_header.php'; ?>
<section class="max-w-3xl mx-auto">
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-semibold">Notifications</h1>
        <form method="post" action="<?= e(base_url('notifications/read')) ?>">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>" />
            <button class="px-3 py-2 rounded-md bg-neutral-800 hover:bg-neutral-700">Mark all read</button>
        </form>
    </div>
    <div class="space-y-2">
        <?php foreach ($items as $it): ?>
            <div class="p-3 rounded-md border border-neutral-800 <?= $it['is_read'] ? 'bg-neutral-900' : 'bg-neutral-900/60' ?>">
                <div class="text-sm">
                    <?php if ($it['type'] === 'like'): ?>
                        <b><?= e($it['actor_email']) ?></b> liked your post
                    <?php elseif ($it['type'] === 'comment'): ?>
                        <b><?= e($it['actor_email']) ?></b> commented on your post
                    <?php elseif ($it['type'] === 'follow'): ?>
                        <b><?= e($it['actor_email']) ?></b> started following you
                    <?php else: ?>
                        Activity from <b><?= e($it['actor_email']) ?></b>
                    <?php endif; ?>
                    <span class="text-neutral-400 ml-2"><?= e(date('M j, H:i', strtotime($it['created_at']))) ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/layout_footer.php'; ?>


