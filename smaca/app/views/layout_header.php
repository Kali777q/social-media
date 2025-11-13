<?php
?><!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<meta name="robots" content="noindex, nofollow" />
	<title><?= e(APP_NAME) ?></title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
	<script src="https://cdn.tailwindcss.com"></script>
	<link rel="icon" href="<?= e(base_url('favicon.ico')) ?>" />
	<style>
		body { font-family: 'Inter', system-ui, -apple-system, Segoe UI, Roboto, 'Helvetica Neue', Arial, 'Noto Sans', 'Apple Color Emoji', 'Segoe UI Emoji'; }
		html.light { filter: invert(1) hue-rotate(180deg); }
		html.light img, html.light video { filter: invert(1) hue-rotate(180deg); }
	</style>
</head>
<body class="bg-neutral-950 text-neutral-100 min-h-screen">
	    <?php $currentPath = trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/', '/'); ?>
    <div class="max-w-5xl mx-auto px-4 py-6 flex gap-6">
		<aside class="w-16 shrink-0">
			<div class="sticky top-2 mb-4">
				<img src="<?= e(base_url('banner.png')) ?>" alt="SMACA" class="w-12 h-12 rounded-xl object-cover border border-neutral-800 mx-auto" />
			</div>
			<nav class="sticky top-8 space-y-4 text-2xl">
				<?php if (is_logged_in()): ?>
				<a title="Home" class="block p-3 rounded-xl transition-transform hover:-translate-y-0.5 <?= str_starts_with($currentPath, 'feed') || $currentPath==='' ? 'bg-neutral-800' : 'hover:bg-neutral-800/60' ?>" href="<?= e(base_url('feed')) ?>">🏠</a>
				<a title="Search" class="block p-3 rounded-xl transition-transform hover:-translate-y-0.5 <?= str_starts_with($currentPath, 'discover') ? 'bg-neutral-800' : 'hover:bg-neutral-800/60' ?>" href="<?= e(base_url('discover')) ?>">🔍</a>
				<a title="Live" class="block p-3 rounded-xl transition-transform hover:-translate-y-0.5 <?= str_starts_with($currentPath, 'live') ? 'bg-neutral-800' : 'hover:bg-neutral-800/60' ?>" href="<?= e(base_url('live')) ?>">🔴</a>
				<a title="Notifications" class="block p-3 rounded-xl transition-transform hover:-translate-y-0.5 <?= str_starts_with($currentPath, 'notifications') ? 'bg-neutral-800' : 'hover:bg-neutral-800/60' ?>" href="<?= e(base_url('notifications')) ?>">🔔</a>
				<a title="Messages" class="block p-3 rounded-xl transition-transform hover:-translate-y-0.5 <?= str_starts_with($currentPath, 'messages') ? 'bg-neutral-800' : 'hover:bg-neutral-800/60' ?>" href="<?= e(base_url('messages')) ?>">💬</a>
				<a title="Profile" class="block p-3 rounded-xl transition-transform hover:-translate-y-0.5 <?= str_starts_with($currentPath, 'profile') ? 'bg-neutral-800' : 'hover:bg-neutral-800/60' ?>" href="<?= e(base_url('profile')) ?>">👤</a>
				<?php else: ?>
				<a title="Login" class="block p-3 rounded-xl hover:bg-neutral-800/60 transition-transform hover:-translate-y-0.5" href="<?= e(base_url('login')) ?>">🔑</a>
				<?php endif; ?>
			</nav>
		</aside>
		<main class="flex-1">
			<?php if (!empty($_SESSION['flash'])): ?>
				<div class="mb-4 p-3 rounded-md bg-amber-500/15 text-amber-300 border border-amber-500/30">
					<?= e($_SESSION['flash']); unset($_SESSION['flash']); ?>
				</div>
			<?php endif; ?>
			
