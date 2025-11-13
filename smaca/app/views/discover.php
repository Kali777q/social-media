<?php require __DIR__ . '/layout_header.php'; ?>
<section class="max-w-3xl mx-auto">
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-semibold">Discover</h1>
        <form method="get" action="<?= e(base_url('discover')) ?>" class="flex items-center gap-2">
            <input name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Search users" class="px-3 py-2 rounded-md bg-neutral-800 border border-neutral-700" />
            <button class="px-3 py-2 rounded-md bg-white text-black">Search</button>
        </form>
    </div>
    <div class="space-y-2">
        <?php foreach ($users as $u): ?>
            <div class="flex items-center justify-between p-3 rounded-md border border-neutral-800 bg-neutral-900">
                <div class="flex items-center gap-3">
                    <img class="w-8 h-8 rounded-full" alt="avatar" src="<?= e(gravatar_url($u['email'], 64)) ?>" />
                    <a class="font-semibold hover:underline" href="<?= e(base_url('profile?id=' . (int)$u['id'])) ?>"><?= e($u['email']) ?></a>
                </div>
                <?php if ((int)$u['id'] !== (int)($_SESSION['user_id'] ?? 0)): ?>
                    <form method="post" action="<?= e(base_url($u['following'] ? 'unfollow' : 'follow')) ?>">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>" />
                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>" />
                        <button class="px-3 py-1.5 rounded-md <?= $u['following'] ? 'bg-neutral-600 text-white' : 'bg-neutral-800 hover:bg-neutral-700' ?>"><?= $u['following'] ? 'Following' : 'Follow' ?></button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/layout_footer.php'; ?>


