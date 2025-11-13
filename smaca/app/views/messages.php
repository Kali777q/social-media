<?php require __DIR__ . '/layout_header.php'; ?>
<section class="max-w-3xl mx-auto">
  <h1 class="text-2xl font-semibold mb-4">Messages</h1>
  <div class="rounded-xl border border-neutral-800 bg-neutral-900/60">
    <div class="flex h-[70vh]">
      <aside class="w-64 border-r border-neutral-800 p-3 overflow-y-auto" id="convos">
        <div class="mb-3">
          <label class="block text-xs text-neutral-400 mb-1">Start new chat (user ID)</label>
          <div class="flex items-center gap-2">
            <input type="number" id="newPeerId" class="w-28 px-2 py-1 rounded-md bg-neutral-800 border border-neutral-700 text-sm" placeholder="e.g. 2" />
            <button id="startChatBtn" class="px-2 py-1 rounded-md bg-neutral-800 hover:bg-neutral-700 text-sm">Start</button>
          </div>
        </div>
      </aside>
      <div class="flex-1 flex flex-col">
        <div id="chat-head" class="h-12 border-b border-neutral-800 flex items-center gap-3 px-4 text-sm text-neutral-300"></div>
        <div id="chat-log" class="flex-1 overflow-y-auto p-4 space-y-2 bg-neutral-900/40"></div>
        <form id="composer" method="post" action="<?= e(base_url('chat/send')) ?>" enctype="multipart/form-data" class="border-t border-neutral-800 p-3 flex items-center gap-2">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>" />
          <input type="hidden" name="peer" />
          <label class="px-2 py-2 rounded-md bg-neutral-800 hover:bg-neutral-700 cursor-pointer text-sm">
            📎<input type="file" name="attachment" accept="image/jpeg,image/png,image/webp" class="hidden" />
          </label>
          <input type="text" name="body" maxlength="1000" placeholder="Message…" class="flex-1 px-3 py-2 rounded-md bg-neutral-800 border border-neutral-700" />
          <button class="px-3 py-2 rounded-md bg-gradient-to-r from-pink-600 to-violet-600 text-white hover:from-pink-500 hover:to-violet-500">Send</button>
        </form>
      </div>
    </div>
  </div>
</section>
<script>
const ME = <?= (int)($_SESSION['user_id'] ?? 0) ?>;
const chatLog = document.getElementById('chat-log');
const convosEl = document.getElementById('convos');
const chatHead = document.getElementById('chat-head');
const uploadsBase = '<?= e(base_url('uploads/')) ?>';
const convMap = new Map(); // id -> {id,email,avatar_path}
let lastId = 0; // last message id in current thread

function fmtTime(ts){ try { return new Date(ts.replace(' ','T')+'Z').toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});} catch(e){ return ''; } }
function bubble(m){
  const mine = m.sender_id == ME;
  const cls = mine ? 'bg-pink-600 text-white ml-auto' : 'bg-neutral-800 text-neutral-100';
  const body = m.body ? `<div>${m.body}</div>` : '';
  const img = m.attachment_path ? `<img src="${uploadsBase + m.attachment_path}" class="mt-1 max-w-[220px] rounded-md border border-neutral-700"/>` : '';
  return `<div class="max-w-[80%] ${mine?'ml-auto text-right':''}"><div class="inline-block px-3 py-2 rounded-2xl ${cls}">${body}${img}</div><div class="text-[10px] text-neutral-500 mt-0.5">${fmtTime(m.created_at)}</div></div>`;
}

function renderMessages(rows){
  chatLog.innerHTML = rows.map(bubble).join('');
  lastId = rows.length ? rows[rows.length-1].id : 0;
  chatLog.scrollTop = chatLog.scrollHeight;
}
function appendMessages(rows){
  if (!rows || !rows.length) return;
  const frag = document.createDocumentFragment();
  rows.forEach(m => { const div = document.createElement('div'); div.innerHTML = bubble(m); frag.appendChild(div.firstChild); lastId = m.id; });
  chatLog.appendChild(frag);
  chatLog.scrollTop = chatLog.scrollHeight;
}

async function poll(){
  const peer = document.querySelector('#composer input[name="peer"]').value;
  if (!peer) return;
  try {
    const url = '<?= e(base_url('chat/list')) ?>?peer=' + encodeURIComponent(peer) + (lastId? ('&since='+encodeURIComponent(lastId)) : '');
    const r = await fetch(url, {cache:'no-store'});
    if (!r.ok) return;
    const data = await r.json();
    if (lastId === 0) { renderMessages(data); } else { appendMessages(data); }
  } catch(e) {}
}
let pollTimer = setInterval(poll, 3000);

async function loadConversations(selectPeer=null){
  try {
    const r = await fetch('<?= e(base_url('chat/conversations')) ?>', {cache:'no-store'});
    if (!r.ok) return;
    const conv = await r.json();
    convMap.clear();
    convosEl.innerHTML = conv.length ? conv.map(c => {
      convMap.set(String(c.id), c);
      const initial = (c.email||'?').slice(0,1).toUpperCase();
      const avatar = c.avatar_path ? `<img src="${uploadsBase + c.avatar_path}" class="w-8 h-8 rounded-full object-cover border border-neutral-700"/>` : `<div class=\"w-8 h-8 rounded-full bg-neutral-700 grid place-items-center\">${initial}</div>`;
      return `<button class='w-full flex items-center gap-3 px-3 py-2 rounded-md hover:bg-neutral-800/60' data-peer='${c.id}'>${avatar}<span class='truncate text-left text-sm'>${c.email}</span></button>`;
    }).join('') : `<div class='text-neutral-500 text-sm px-2'>No conversations yet. Select a user to start chatting.</div>`;
    convosEl.querySelectorAll('button[data-peer]').forEach(btn => {
      btn.addEventListener('click', () => selectConversation(btn.getAttribute('data-peer')));
    });
    if (selectPeer) {
      selectConversation(selectPeer);
    } else if (conv.length) {
      selectConversation(conv[0].id);
    }
  } catch(e) {}
}

function highlight(peer){
  convosEl.querySelectorAll('button[data-peer]').forEach(b => {
    b.classList.toggle('bg-neutral-800', b.getAttribute('data-peer') === String(peer));
  });
}

async function selectConversation(peer){
  document.querySelector('#composer input[name="peer"]').value = peer;
  highlight(peer);
  const info = convMap.get(String(peer));
  if (info) {
    const initial = (info.email||'?').slice(0,1).toUpperCase();
    const avatar = info.avatar_path ? `<img src="${uploadsBase + info.avatar_path}" class="w-7 h-7 rounded-full object-cover border border-neutral-700"/>` : `<div class=\"w-7 h-7 rounded-full bg-neutral-700 grid place-items-center text-xs\">${initial}</div>`;
    chatHead.innerHTML = `${avatar}<span class='font-medium'>${info.email}</span>`;
  } else {
    chatHead.innerHTML = '';
  }
  await poll();
  document.querySelector('#composer input[name="body"]').focus();
  try { await fetch('<?= e(base_url('chat/markRead')) ?>', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:new URLSearchParams({csrf:'<?= e(csrf_token()) ?>', peer:String(peer)})}); } catch(e) {}
}

document.getElementById('composer').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = e.currentTarget;
  const fd = new FormData(form);
  try {
    const res = await fetch(form.action, {method:'POST', body: fd, headers:{'X-Requested-With':'fetch'}});
    if (res.ok) {
      form.body.value='';
      poll();
      // refresh convos so a new peer appears if first message
      loadConversations(document.querySelector('#composer input[name="peer"]').value);
    }
  } catch(e) {}
});

document.getElementById('startChatBtn').addEventListener('click', (e) => {
  e.preventDefault();
  const v = (document.getElementById('newPeerId').value||'').trim();
  if (!v) return;
  selectConversation(v);
});

// Prefill peer from URL and load convos
(function(){
  const params = new URLSearchParams(location.search);
  const peer = params.get('peer');
  loadConversations(peer);
  if (peer) selectConversation(peer);
})();
</script>
<?php require __DIR__ . '/layout_footer.php'; ?>
