<?php require __DIR__ . '/layout_header.php'; ?>
<?php $isMe = ((int)($_GET['id'] ?? 0)) === 0 || (int)($_GET['id'] ?? 0) === (int)($_SESSION['user_id'] ?? 0) || (!empty($_GET['u']) && isset($user['username']) && $_GET['u'] === ($user['username'] ?? '')); ?>
<section class="max-w-3xl mx-auto">
    <h1 class="text-2xl font-semibold mb-6">Profile</h1>
    <div class="space-y-3 bg-neutral-900/60 p-5 rounded-xl border border-neutral-800">
        <div class="flex items-center gap-4">
            <img class="w-16 h-16 rounded-full object-cover border border-neutral-800" alt="avatar" src="<?= e(avatar_url($user['avatar_path'] ?? null, $user['email'] ?? '')) ?>" />
            <?php if ($isMe): ?>
            <form method="post" action="<?= e(base_url('profile/avatar')) ?>" enctype="multipart/form-data" class="flex items-center gap-2">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>" />
                <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="text-sm" required />
                <button class="px-3 py-1.5 rounded-md bg-gradient-to-r from-pink-600 to-violet-600 text-white hover:from-pink-500 hover:to-violet-500">Upload</button>
            </form>
            <?php endif; ?>
        </div>
        <?php if (!empty($user['username'])): ?>
        <div class="flex items-center justify-between"><span class="text-neutral-400">Username</span><span>@<?= e($user['username']) ?></span></div>
        <?php endif; ?>
        <div class="flex items-center justify-between"><span class="text-neutral-400">Email</span><span><?= e($user['email'] ?? '') ?></span></div>
        <div class="flex items-center justify-between"><span class="text-neutral-400">Member since</span><span><?= e(date('M j, Y', strtotime($user['created_at'] ?? 'now'))) ?></span></div>
        <div class="flex items-center justify-between"><span class="text-neutral-400">Posts</span><span><?= (int)$count ?></span></div>
        <div class="flex items-center justify-between"><span class="text-neutral-400">Followers</span><span><?= (int)$followers ?></span></div>
        <div class="flex items-center justify-between"><span class="text-neutral-400">Following</span><span><?= (int)$following ?></span></div>
        <?php if (!empty($user['bio'])): ?>
        <div class="pt-2 text-sm text-neutral-300 whitespace-pre-wrap"><?= nl2br(e($user['bio'])) ?></div>
        <?php endif; ?>
        <div class="pt-2 flex items-center gap-2">
            <button id="shareBtn" class="px-3 py-1.5 rounded-md bg-neutral-800 hover:bg-neutral-700">Share</button>
            <div id="shareModal" class="hidden mt-2 p-3 border border-neutral-800 rounded-md bg-neutral-900 w-full max-w-md">
                <div class="text-sm mb-2">Share this profile</div>
                <div class="flex items-center gap-2 mb-2">
                    <input id="shareUrl" class="flex-1 px-2 py-1 rounded bg-neutral-800 border border-neutral-700 text-sm" readonly />
                    <button id="copyBtn" class="px-2 py-1 rounded bg-neutral-800 hover:bg-neutral-700 text-sm">Copy</button>
                </div>
                <img id="qrImg" alt="QR" class="w-40 h-40 border border-neutral-800 rounded bg-white" />
            </div>
        </div>
        <?php if (!$isMe): ?>
            <form method="post" action="<?= e(base_url(($isFollowing ?? false) ? 'unfollow' : 'follow')) ?>" class="pt-2">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>" />
                <input type="hidden" name="user_id" value="<?= (int)($_GET['id'] ?? 0) ?>" />
                <button class="px-3 py-2 rounded-md <?= ($isFollowing ?? false) ? 'bg-neutral-600 text-white' : 'bg-white text-black' ?>"><?= ($isFollowing ?? false) ? 'Following' : 'Follow' ?></button>
            </form>
        <?php endif; ?>

        <?php if ($isMe && (isset($user['username']) || isset($user['bio']))): ?>
        <form method="post" action="<?= e(base_url('profile/update')) ?>" class="pt-3 space-y-2">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>" />
            <?php if (isset($user['username'])): ?>
            <div class="flex items-center gap-2">
                <label class="w-28 text-neutral-400 text-sm">Username</label>
                <input type="text" name="username" value="<?= e($user['username'] ?? '') ?>" placeholder="yourname" class="flex-1 px-2 py-1 rounded bg-neutral-800 border border-neutral-700 text-sm" />
            </div>
            <?php endif; ?>
            <?php if (isset($user['bio'])): ?>
            <div class="flex items-start gap-2">
                <label class="w-28 text-neutral-400 text-sm">Bio</label>
                <textarea name="bio" rows="3" class="flex-1 px-2 py-1 rounded bg-neutral-800 border border-neutral-700 text-sm"><?= e($user['bio'] ?? '') ?></textarea>
            </div>
            <?php endif; ?>
            <div class="text-right">
                <button class="px-3 py-1.5 rounded-md bg-neutral-800 hover:bg-neutral-700 text-sm">Save</button>
            </div>
        </form>
        <?php endif; ?>
    </div>
    <div class="mt-6">
        <h2 class="font-semibold mb-3">Posts</h2>
        <div class="grid grid-cols-3 gap-2">
            <?php foreach ($myPosts as $p): ?>
                <?php $ext = strtolower(pathinfo($p['image_path'], PATHINFO_EXTENSION)); $isVideo = in_array($ext, ['mp4','webm','ogv'], true); ?>
                <a href="<?= e(base_url('uploads/' . $p['image_path'])) ?>" class="block group relative">
                    <?php if ($isVideo): ?>
                        <video data-post-id="<?= (int)$p['id'] ?>" muted preload="metadata" class="w-full h-full object-cover rounded-md">
                            <source src="<?= e(base_url('uploads/' . $p['image_path'])) ?>" type="video/<?= $ext === 'ogv' ? 'ogg' : $ext ?>">
                        </video>
                        <?php if (!empty($p['views'])): ?>
                        <div class="absolute bottom-1 right-1 text-[11px] bg-black/50 px-1.5 py-0.5 rounded">👁️ <?= (int)$p['views'] ?></div>
                        <?php endif; ?>
                    <?php else: ?>
                        <img class="w-full h-full object-cover rounded-md" alt="post" src="<?= e(base_url('uploads/' . $p['image_path'])) ?>" />
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<script>
(function(){
  // Share modal logic
  const btn = document.getElementById('shareBtn');
  const modal = document.getElementById('shareModal');
  const urlInput = document.getElementById('shareUrl');
  const copyBtn = document.getElementById('copyBtn');
  const qrImg = document.getElementById('qrImg');
  if (btn && modal && urlInput && copyBtn && qrImg) {
    const params = new URLSearchParams();
    <?php if (!empty($user['username'])): ?>
      const profileUrl = '<?= e(base_url('profile?u=' . urlencode($user['username'] ?? ''))) ?>';
    <?php else: ?>
      const profileUrl = '<?= e(base_url('profile?id=' . (int)($user['id'] ?? 0))) ?>';
    <?php endif; ?>
    urlInput.value = profileUrl;
    qrImg.src = 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=' + encodeURIComponent(profileUrl);
    btn.addEventListener('click', () => { modal.classList.toggle('hidden'); });
    copyBtn.addEventListener('click', async () => {
      try { await navigator.clipboard.writeText(urlInput.value); copyBtn.textContent='Copied'; setTimeout(()=>copyBtn.textContent='Copy',1000); } catch(e) {}
    });
    if (navigator.share) {
      btn.addEventListener('dblclick', async () => { try { await navigator.share({title:'SMACA Profile', url: profileUrl}); } catch(e){} });
    }
  }
  // Increment video views when entering viewport
  const vids = document.querySelectorAll('video[data-post-id]');
  if (IntersectionObserver && vids.length) {
    const seen = new Set();
    const io = new IntersectionObserver(entries => {
      entries.forEach(e => {
        if (e.isIntersecting) {
          const id = e.target.getAttribute('data-post-id');
          if (id && !seen.has(id)) {
            seen.add(id);
            fetch('<?= e(base_url('posts/view')) ?>?id='+encodeURIComponent(id)).catch(()=>{});
          }
        }
      });
    }, {threshold: 0.6});
    vids.forEach(v => io.observe(v));
  }
})();
</script>
<?php require __DIR__ . '/layout_footer.php'; ?>
