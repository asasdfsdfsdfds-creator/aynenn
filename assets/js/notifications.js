(function(){
  const bell = document.querySelector('[data-notif-bell]');
  const badge = document.querySelector('[data-notif-badge]');
  const panel = document.querySelector('[data-notif-panel]');
  const list = document.querySelector('[data-notif-list]');
  if (!bell || !badge || !panel || !list) return;

  // Paneli her koşulda gizli başlat
  panel.style.setProperty('display', 'none', 'important');

  let lastId = 0;
  let open = false;

  function render(items, unread) {
    badge.textContent = unread > 0 ? String(unread) : '';
    badge.style.display = unread > 0 ? 'inline-block' : 'none';
    list.innerHTML = '';
    if (!items.length) {
      list.innerHTML = '<li class="px-3 py-2 text-sm text-slate-500">Yeni bildirimin yok.</li>';
      return;
    }
    for (const it of items) {
      if (it.id > lastId) lastId = it.id;
      const li = document.createElement('li');
      li.className = 'px-3 py-2 hover:bg-slate-50 border-b last:border-b-0';
      const actor = it.actor_username ? '@' + it.actor_username + ' ' : '';
      const msg = it.message || '';
      const t = new Date((it.created_at || '').replace(' ', 'T'));
      li.innerHTML = '<div class="text-sm text-slate-800">' + actor + msg + '</div>' +
                     '<div class="text-xs text-slate-500">' + (isNaN(t) ? '' : t.toLocaleString()) + '</div>';
      list.appendChild(li);
    }
  }

  async function fetchNotifs() {
    try {
      const res = await fetch('/api/notifications_fetch.php?limit=20' + (lastId ? '&after_id=' + lastId : ''));
      const data = await res.json();
      if (!data.success) return;
      render(data.items, data.unread);
    } catch (e) {}
  }

  async function markAllRead() {
    try {
      await fetch('/api/notifications_mark_read.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({all:true})
      });
      badge.style.display = 'none';
      badge.textContent = '';
    } catch (e) {}
  }

  bell.addEventListener('click', async function(ev){
    ev.preventDefault(); ev.stopPropagation();
    open = !open;
    panel.style.setProperty('display', open ? 'block' : 'none', 'important');
    if (open) {
      await fetchNotifs();
      await markAllRead();
    }
  });

  document.addEventListener('click', function(ev){
    if (!open) return;
    const root = panel.closest('[data-notif-inline]') || panel;
    if (root && !root.contains(ev.target)) {
      open = false;
      panel.style.setProperty('display', 'none', 'important');
    }
  });

  setInterval(fetchNotifs, 30000);
  fetchNotifs();
})();
