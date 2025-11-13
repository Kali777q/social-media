<?php require __DIR__ . '/layout_header.php'; ?>
<section class="max-w-4xl mx-auto">
	<div class="relative overflow-hidden rounded-3xl border border-neutral-800 bg-neutral-950">
		<!-- animated gradient background -->
		<div class="pointer-events-none absolute inset-0 opacity-40" style="background: radial-gradient(800px 400px at -10% -20%, #ef4444 0%, transparent 60%), radial-gradient(800px 400px at 110% 120%, #22d3ee 0%, transparent 60%), radial-gradient(700px 350px at 50% 120%, #a78bfa 0%, transparent 60%);"></div>
		<div class="relative p-8 md:p-12 grid md:grid-cols-2 gap-10 items-center">
			<div>
				<h1 class="text-4xl md:text-5xl font-extrabold leading-tight tracking-tight">Your private social <span class="text-white/90">playground</span></h1>
				<p class="mt-4 text-neutral-300">Fast, minimal, and for friends only. Share photos, react, chat live.</p>
				<ul class="mt-6 grid grid-cols-2 gap-3 text-sm">
					<li class="p-3 rounded-xl bg-neutral-900/70 border border-neutral-800">No public profiles</li>
					<li class="p-3 rounded-xl bg-neutral-900/70 border border-neutral-800">Live updates</li>
					<li class="p-3 rounded-xl bg-neutral-900/70 border border-neutral-800">Likes & comments</li>
					<li class="p-3 rounded-xl bg-neutral-900/70 border border-neutral-800">Clean, ad‑free UI</li>
				</ul>
			</div>
			<div class="text-center md:text-left">
				<a href="<?= e(base_url('google/start')) ?>" class="inline-flex items-center gap-3 w-full md:w-auto justify-center px-5 py-3 rounded-xl bg-white text-black font-semibold hover:bg-neutral-200 shadow-md">
					<!-- Google G icon -->
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="22" height="22"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.4 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3 0 5.7 1.1 7.8 3l5.7-5.7C34.4 6.1 29.5 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.7-.4-3.9z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.4 16.4 18.8 14 24 14c3 0 5.7 1.1 7.8 3l5.7-5.7C34.4 6.1 29.5 4 24 4 16.5 4 9.9 8.1 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 10-2 13.5-5.2l-6.2-5.1C29.2 36 26.7 37 24 37c-5.2 0-9.6-3.6-11.4-8.6l-6.5 5C9.9 39.9 16.5 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-1.6 4.4-6.1 8-11.3 8-6.6 0-12-5.4-12-12s5.4-12 12-12c3 0 5.7 1.1 7.8 3l5.7-5.7C34.4 6.1 29.5 4 24 4c-7.5 0-14 4.1-17.7 10.7l6.6 4z"/></svg>
					Continue with Google
				</a>
				<?php if (INVITE_CODE !== ''): ?>
					<p class="text-xs text-neutral-400 mt-3">Invite-only access.</p>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>
<?php require __DIR__ . '/layout_footer.php'; ?>

