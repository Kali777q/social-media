<?php foreach ($messages as $m): ?>
<div class="p-3 rounded-lg border border-neutral-800 bg-neutral-900/40 flex items-start justify-between gap-3">
	<div>
		<div class="text-sm">
			<span class="font-semibold text-neutral-100"><?= e($m['email']) ?></span>
			<span class="text-neutral-500 ml-2"><?= e(date('M j, H:i', strtotime($m['created_at']))) ?></span>
		</div>
		<div class="mt-1">
			<?= nl2br(e($m['body'])) ?>
		</div>
	</div>
</div>
<?php endforeach; ?>

