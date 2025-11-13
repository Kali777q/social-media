<?php require __DIR__ . '/layout_header.php'; ?>
<section class="grid md:grid-cols-3 gap-6">
    <div class="md:col-span-2 space-y-6">
        <div class="flex items-center justify-between bg-neutral-900/60 p-4 rounded-xl border border-neutral-800">
            <div class="flex items-center gap-2 text-sm">
                <?php $tab = $_GET['tab'] ?? 'all'; ?>
                <a href="<?= e(base_url('feed?tab=all')) ?>" class="px-3 py-1.5 rounded-md <?= $tab==='all'?'bg-white text-black':'bg-neutral-800' ?>">All</a>
                <a href="<?= e(base_url('feed?tab=following')) ?>" class="px-3 py-1.5 rounded-md <?= $tab==='following'?'bg-white text-black':'bg-neutral-800' ?>">Following</a>
            </div>
            <div class="text-sm text-neutral-400">SMACA</div>
        </div>
        <div class="bg-neutral-900/60 p-4 rounded-xl border border-neutral-800 overflow-x-auto whitespace-nowrap">
            <form method="post" action="<?= e(base_url('stories/create')) ?>" enctype="multipart/form-data" class="inline-flex items-center gap-3 mr-4">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>" />
                <label class="inline-flex items-center gap-2 cursor-pointer" id="addStoryTrigger">
                    <span class="w-12 h-12 rounded-full bg-gradient-to-br from-pink-600 to-violet-600 text-white flex items-center justify-center">＋</span>
                    <input type="file" name="media" accept="image/*,video/*" class="hidden" onchange="this.form.submit()" />
                    <span class="text-sm">Add story</span>
                </label>
            </form>
            <span id="stories-bar"></span>
        </div>
		<form method="post" action="<?= e(base_url('feed')) ?>" enctype="multipart/form-data" class="bg-neutral-900/60 p-5 rounded-xl border border-neutral-800">
			<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>" />
            <h2 class="font-semibold mb-3">Create post</h2>
			<label class="block mb-3">
				<span class="text-sm text-neutral-300">Media (image or video)</span>
				<input type="file" name="media" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/ogg" required class="mt-1 block w-full text-sm file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-neutral-200 file:text-black hover:file:bg-white" />
			</label>
			<label class="block mb-4">
				<span class="text-sm text-neutral-300">Caption</span>
				<textarea name="caption" rows="2" class="mt-1 w-full px-3 py-2 rounded-md bg-neutral-800 border border-neutral-700 focus:outline-none focus:ring-2 focus:ring-neutral-500" placeholder="Say something..."></textarea>
			</label>
            <button class="px-4 py-2 rounded-md bg-white text-black font-semibold hover:bg-neutral-200">Post</button>
			<p class="text-xs text-neutral-500 mt-2">Max <?= (int)MAX_UPLOAD_SIZE_MB ?>MB. Images (JPEG/PNG/WEBP) or Videos (MP4/WebM/Ogg).</p>
        </form>
        <script>
        // Progressive enhancement: submit like/follow/comment without full reload
        document.addEventListener('click', async (e) => {
            const btn = e.target.closest('button'); if (!btn) return;
            const form = e.target.closest('form'); if (!form) return;
            const action = form.getAttribute('action') || '';
            if (/(like|unlike|follow|unfollow|delete-comment|delete-post|comment)$/.test(action)) {
                e.preventDefault();
                const fd = new FormData(form);
                const res = await fetch(action, { method: 'POST', body: fd, headers: {'X-Requested-With':'fetch'} });
                if (/(delete-post|comment|delete-comment)$/.test(action)) {
                    location.reload();
                } else {
                    // like/follow: reload to simplify for now
                    location.reload();
                }
            }
        });

        // Stories bar load
        (async function(){
            try {
                const res = await fetch('<?= e(base_url('stories/list')) ?>', {cache:'no-store'});
                if (!res.ok) return;
                const items = await res.json();
                const bar = document.getElementById('stories-bar');
                bar.innerHTML = items.map(s => {
                    const img = s.media_type.startsWith('image/') ? `<?= e(base_url('uploads/')) ?>${s.media_path}` : `https://www.gravatar.com/avatar/${md5(s.email)}?d=identicon`;
                    return `<a href="<?= e(base_url('uploads/')) ?>${s.media_path}" class="inline-flex flex-col items-center mr-3">
                        <img src="${img}" class="w-12 h-12 rounded-full object-cover" />
                        <span class="text-xs text-neutral-400 max-w-[72px] truncate">${s.email}</span>
                    </a>`;
                }).join('');
            } catch(e) {}
        })();

        // In-feed autoplay and mute toggle
        const videos = document.querySelectorAll('.feed-video');
        const io = new IntersectionObserver(entries => {
            entries.forEach(en => {
                if (en.isIntersecting) {
                    en.target.play().catch(()=>{});
                } else {
                    en.target.pause();
                }
            });
        }, { threshold: 0.5 });
        videos.forEach(v => io.observe(v));
        document.addEventListener('click', (e) => {
            const t = e.target.closest('.toggle-audio'); if (!t) return;
            const v = t.parentElement.querySelector('video');
            v.muted = !v.muted;
            t.textContent = v.muted ? 'Unmute' : 'Mute';
        });
        </script>
        <script>
        (function(){
            const trigger = document.getElementById('addStoryTrigger');
            if (!trigger) return;
            trigger.addEventListener('click', function(e){
                const input = this.querySelector('input[type="file"]');
                if (input) input.click();
            });
        })();
        </script>

		<?php foreach ($posts as $post): ?>
            <article class="rounded-xl overflow-hidden border border-neutral-800 bg-neutral-900/40">
                <header class="p-4 text-sm text-neutral-300 flex items-center justify-between">
                    <a href="<?php $u = $post['username'] ?? null; echo e(base_url($u ? ('profile?u=' . urlencode($u)) : ('profile?id=' . (int)$post['user_id']))); ?>" class="flex items-center gap-3 hover:opacity-90">
                        <img class="w-8 h-8 rounded-full" alt="avatar" src="<?= e(avatar_url($post['avatar_path'] ?? null, $post['email'])) ?>" />
                        <div>
                            <span class="font-semibold text-neutral-100"><?= e(($post['username'] ?? '') ? ('@'.$post['username']) : $post['email']) ?></span>
                            <span class="ml-2 text-neutral-500"><?= e(date('M j, Y H:i', strtotime($post['created_at']))) ?></span>
                        </div>
                    </a>
                    <?php if ((int)$post['user_id'] === current_user_id()): ?>
						<form method="post" action="<?= e(base_url('delete-post')) ?>">
							<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>" />
							<input type="hidden" name="id" value="<?= (int)$post['id'] ?>" />
							<button class="text-neutral-400 hover:text-red-400">Delete</button>
						</form>
                    <?php else: ?>
                        <form method="post" action="<?= e(base_url($post['following'] ? 'unfollow' : 'follow')) ?>" class="flex items-center gap-2">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>" />
                            <input type="hidden" name="user_id" value="<?= (int)$post['user_id'] ?>" />
                            <button class="px-3 py-1.5 rounded-md <?= $post['following'] ? 'bg-neutral-600 text-white' : 'bg-neutral-800 hover:bg-neutral-700' ?>">
                                <?= $post['following'] ? 'Following' : 'Follow' ?>
                            </button>
                            <a class="px-3 py-1.5 rounded-md bg-gradient-to-r from-pink-600 to-violet-600 text-white hover:from-pink-500 hover:to-violet-500" href="<?= e(base_url('messages?peer=' . (int)$post['user_id'])) ?>">Message</a>
                        </form>
                    <?php endif; ?>
				</header>
				<div class="bg-black">
					<?php $ext = strtolower(pathinfo($post['image_path'], PATHINFO_EXTENSION)); $isVideo = in_array($ext, ['mp4','webm','ogv'], true); ?>
                    <?php if ($isVideo): ?>
                        <div class="relative">
                            <video playsinline muted preload="metadata" class="w-full h-auto feed-video">
                                <source src="<?= e(base_url('uploads/' . $post['image_path'])) ?>" type="video/<?= $ext === 'ogv' ? 'ogg' : $ext ?>">
                                Your browser does not support the video tag.
                            </video>
                            <button class="absolute bottom-3 right-3 px-3 py-1.5 rounded-md bg-black/60 text-white text-sm toggle-audio">Unmute</button>
                        </div>
					<?php else: ?>
						<img alt="post image" loading="lazy" class="w-full h-auto" src="<?= e(base_url('uploads/' . $post['image_path'])) ?>" />
					<?php endif; ?>
				</div>
				<?php if (!empty($post['caption'])): ?>
					<p class="p-4"><?= nl2br(e($post['caption'])) ?></p>
				<?php endif; ?>
				<div class="px-4 pb-4">
                    <div class="flex items-center gap-4 py-2">
						<form method="post" action="<?= e(base_url($post['liked_by_me'] ? 'unlike' : 'like')) ?>">
							<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>" />
							<input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>" />
                            <button class="px-3 py-1.5 rounded-md <?= $post['liked_by_me'] ? 'bg-pink-600 hover:bg-pink-500' : 'bg-neutral-800 hover:bg-neutral-700' ?>">
                                <?= $post['liked_by_me'] ? '♥ Liked' : '♡ Like' ?>
                            </button>
						</form>
						<span class="text-neutral-400 text-sm"><?= (int)$post['like_count'] ?> likes</span>
					</div>
					<div class="space-y-2">
						<?php foreach ($post['comments'] as $c): ?>
							<div class="text-sm flex items-start justify-between gap-3">
								<div>
									<span class="font-semibold text-neutral-200"><?= e($c['email']) ?></span>
									<span class="text-neutral-400 ml-2"><?= e(date('M j, H:i', strtotime($c['created_at']))) ?></span>
									<div class="text-neutral-100 mt-1"><?= nl2br(e($c['body'])) ?></div>
								</div>
								<?php if ((int)$c['user_id'] === current_user_id() || (int)$post['user_id'] === current_user_id()): ?>
									<form method="post" action="<?= e(base_url('delete-comment')) ?>" class="shrink-0">
										<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>" />
										<input type="hidden" name="id" value="<?= (int)$c['id'] ?>" />
										<button class="text-neutral-400 hover:text-red-400">Delete</button>
									</form>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
					<form method="post" action="<?= e(base_url('comment')) ?>" class="mt-3 flex items-center gap-2">
						<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>" />
						<input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>" />
						<input type="text" name="body" maxlength="500" placeholder="Add a comment…" class="flex-1 px-3 py-2 rounded-md bg-neutral-800 border border-neutral-700 focus:outline-none focus:ring-2 focus:ring-neutral-500" />
						<button class="px-3 py-2 rounded-md bg-neutral-800 hover:bg-neutral-700">Post</button>
					</form>
				</div>
			</article>
		<?php endforeach; ?>
	</div>
	<aside class="space-y-4">
		<div class="p-4 rounded-xl border border-neutral-800 bg-neutral-900/40">
			<h3 class="font-semibold mb-2">About</h3>
			<p class="text-sm text-neutral-400">Private feed for your friends group. Only members can view.</p>
		</div>
	</aside>
</section>
<?php require __DIR__ . '/layout_footer.php'; ?>

