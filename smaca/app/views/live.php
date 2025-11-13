<?php require __DIR__ . '/layout_header.php'; ?>
<section class="max-w-3xl mx-auto">
<div class="flex items-center justify-between mb-4">
    <h1 class="text-2xl font-semibold">Live</h1>
    <span class="flex items-center gap-2 text-pink-400"><span class="w-2 h-2 rounded-full bg-pink-500 animate-pulse"></span> Live updates</span>
</div>
<div class="mb-6 p-4 rounded-xl border border-neutral-800 bg-neutral-900/60">
    <h2 class="font-semibold mb-2">Go Live</h2>
    <form method="post" action="<?= e(base_url('live/create-room')) ?>" class="flex items-center gap-2">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>" />
        <input name="title" maxlength="120" placeholder="Title of your live" class="flex-1 px-3 py-2 rounded-md bg-neutral-800 border border-neutral-700" />
        <button class="px-3 py-2 rounded-md bg-white text-black">Start</button>
    </form>
</div>

<div class="mb-6 p-4 rounded-xl border border-neutral-800 bg-neutral-900/60">
    <h2 class="font-semibold mb-3">Active Live Rooms</h2>
    <div class="space-y-2">
        <?php if (empty($rooms)): ?>
            <div class="text-neutral-400 text-sm">No one is live right now.</div>
        <?php endif; ?>
        <?php foreach ($rooms as $room): ?>
            <form method="post" action="<?= e(base_url('live/join')) ?>" class="flex items-center justify-between p-3 rounded-md border border-neutral-800 bg-neutral-900">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>" />
                <input type="hidden" name="room_id" value="<?= (int)$room['id'] ?>" />
                <div>
                    <div class="font-semibold"><?= e($room['title']) ?></div>
                    <div class="text-sm text-neutral-400">by <?= e($room['email']) ?> • <?= e(date('M j, H:i', strtotime($room['started_at']))) ?></div>
                </div>
                <button class="px-3 py-2 rounded-md bg-white text-black">Join</button>
            </form>
        <?php endforeach; ?>
    </div>
</div>

<?php $roomId = (int)($_GET['room'] ?? 0); if ($roomId): ?>
<div class="mb-6 p-4 rounded-xl border border-neutral-800 bg-neutral-900/60">
    <h2 class="font-semibold mb-2">Room #<?= (int)$roomId ?></h2>
    <form method="post" action="<?= e(base_url('live/leave')) ?>" class="mb-3">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>" />
        <input type="hidden" name="room_id" value="<?= (int)$roomId ?>" />
        <button class="px-3 py-2 rounded-md bg-neutral-800">Leave room</button>
    </form>
    <div id="live-error" class="hidden mb-3 p-3 rounded-md bg-red-500/10 text-red-300 border border-red-500/30"></div>
    <div class="flex items-center gap-2 mb-3">
        <button id="connectAllBtn" class="px-3 py-2 rounded-md bg-gradient-to-r from-pink-600 to-violet-600 text-white hover:from-pink-500 hover:to-violet-500">Connect</button>
        <span class="text-sm text-neutral-400">Open this room on two browsers to test.</span>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3" id="video-grid">
        <video id="local" autoplay playsinline muted class="w-full bg-black rounded-md"></video>
    </div>
</div>
<?php endif; ?>
	<form method="post" action="<?= e(base_url('live')) ?>" class="mb-4 flex items-center gap-2">
		<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>" />
		<input name="body" maxlength="240" placeholder="Share a quick update (max 240 chars)" class="flex-1 px-3 py-2 rounded-md bg-neutral-800 border border-neutral-700 focus:outline-none focus:ring-2 focus:ring-neutral-500" />
		<button class="px-4 py-2 rounded-md bg-white text-black font-semibold hover:bg-neutral-200">Send</button>
	</form>
	<div id="live-messages" class="space-y-3">
		<?php require __DIR__ . '/live_messages.php'; ?>
	</div>
</section>
<script>
// Simple poll every 5 seconds to refresh messages
setInterval(async () => {
	try {
		const res = await fetch('<?= e(base_url('live?partial=1')) ?>', {cache: 'no-store'});
		if (res.ok) {
			document.getElementById('live-messages').innerHTML = await res.text();
		}
	} catch (e) {}
}, 5000);

// WebRTC with simple HTTP signaling
let localStream; let lastSignalId = 0;
const peers = new Map(); // userId -> RTCPeerConnection
if (<?= $roomId ? 'true' : 'false' ?>) {
  (async () => {
    try {
      localStream = await navigator.mediaDevices.getUserMedia({video: true, audio: true});
      const localEl = document.getElementById('local');
      if (localEl) localEl.srcObject = localStream;
      // connections created on demand per peer
      pollSignals();
    } catch (err) {
      const box = document.getElementById('live-error');
      if (box) { box.textContent = 'Camera/Mic error: ' + (err && err.message ? err.message : 'permission or device issue'); box.classList.remove('hidden'); }
    }
  })();
}

async function sendSignal(type, data) {
    const res = await fetch('<?= e(base_url('live/signal')) ?>', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: new URLSearchParams({
            csrf: '<?= e(csrf_token()) ?>',
            room_id: '<?= (int)$roomId ?>',
            type,
            payload: JSON.stringify(data)
        })
    });
    if (!res.ok) {
        const box = document.getElementById('live-error');
        box && (box.textContent = 'Signal send failed');
        box && box.classList.remove('hidden');
        return false;
    }
    return true;
}

async function pollSignals() {
    try {
        const res = await fetch('<?= e(base_url('live/poll')) ?>?room_id=<?= (int)$roomId ?>&since_id=' + lastSignalId, {cache: 'no-store'});
        if (!res.ok) return setTimeout(pollSignals, 1500);
        const {signals: msgs, participants} = await res.json();
        // ensure video elements for participants
        const grid = document.getElementById('video-grid');
        participants.forEach(p => {
            const uid = p.user_id;
            if (!document.getElementById('remote-' + uid) && uid !== <?= (int)($_SESSION['user_id'] ?? 0) ?>) {
                const v = document.createElement('video'); v.id = 'remote-' + uid; v.autoplay = true; v.playsInline = true; v.className = 'w-full bg-black rounded-md';
                grid.appendChild(v);
            }
        });
        for (const m of msgs) {
            lastSignalId = Math.max(lastSignalId, m.id);
            const from = m.from_user_id;
            if (from === <?= (int)($_SESSION['user_id'] ?? 0) ?>) continue; // skip own
            const data = JSON.parse(m.payload);
            let pc = peers.get(from);
            if (!pc) {
                pc = new RTCPeerConnection();
                peers.set(from, pc);
                localStream.getTracks().forEach(t => pc.addTrack(t, localStream));
                pc.ontrack = e => { const v = document.getElementById('remote-' + from); if (v) v.srcObject = e.streams[0]; };
                pc.onicecandidate = e => { if (e.candidate) sendSignal('ice', e.candidate); };
            }
            if (m.type === 'offer' && !pc.currentRemoteDescription) {
                await pc.setRemoteDescription(new RTCSessionDescription(data));
                const answer = await pc.createAnswer();
                await pc.setLocalDescription(answer);
                await sendSignal('answer', answer);
            } else if (m.type === 'answer' && !pc.currentRemoteDescription) {
                await pc.setRemoteDescription(new RTCSessionDescription(data));
            } else if (m.type === 'ice') {
                try { await pc.addIceCandidate(new RTCIceCandidate(data)); } catch (e) {}
            }
        }
    } catch (e) {}
    setTimeout(pollSignals, 1500);
}

// For owner: send initial offer to prompt connections
async function connectAll() {
    const uid = <?= (int)($_SESSION['user_id'] ?? 0) ?>;
    // Just send a dummy offer to start flow; responders will handle
    const pc = new RTCPeerConnection();
    localStream.getTracks().forEach(t => pc.addTrack(t, localStream));
    const offer = await pc.createOffer();
    await pc.setLocalDescription(offer);
    await sendSignal('offer', offer);
    pc.close();
}
document.getElementById('connectAllBtn')?.addEventListener('click', (e) => { e.preventDefault(); connectAll(); });
</script>
<?php require __DIR__ . '/layout_footer.php'; ?>

