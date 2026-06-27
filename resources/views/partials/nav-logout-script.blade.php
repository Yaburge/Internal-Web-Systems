<script>
  function toggleModal(id) {
    var el = document.getElementById(id);
    el.classList.toggle('hidden');
    el.classList.toggle('flex');
  }

  function toggleMobileNav() {
    var nav = document.getElementById('mobileNav');
    var icon = document.getElementById('mobileMenuIcon');
    nav.classList.toggle('hidden');
    icon.className = nav.classList.contains('hidden') ? 'fas fa-bars text-sm' : 'fas fa-xmark text-sm';
  }

  // Logout modal backdrop close
  (function() {
    var el = document.getElementById('logoutModal');
    if (el) el.addEventListener('click', function(e) { if (e.target === el) toggleModal('logoutModal'); });
  })();

  // ==================== NOTIFICATION BELL ====================
  var notifPanelOpen = false;

  function toggleNotifPanel() {
    var panel = document.getElementById('notifPanel');
    notifPanelOpen = !notifPanelOpen;

    // Close mobile nav if open
    var mobileNav = document.getElementById('mobileNav');
    if (mobileNav && !mobileNav.classList.contains('hidden')) {
      mobileNav.classList.add('hidden');
      document.getElementById('mobileMenuIcon').className = 'fas fa-bars text-sm';
    }

    if (notifPanelOpen) {
      panel.classList.remove('hidden');
      panel.style.animation = 'fadeUp 0.2s ease both';
    } else {
      panel.classList.add('hidden');
    }
  }

  // Close notif panel on outside click
  document.addEventListener('click', function(e) {
    var wrapper = document.getElementById('notifWrapper');
    if (wrapper && !wrapper.contains(e.target) && notifPanelOpen) {
      document.getElementById('notifPanel').classList.add('hidden');
      notifPanelOpen = false;
    }
  });

  // Close notif panel on Escape key
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && notifPanelOpen) {
      document.getElementById('notifPanel').classList.add('hidden');
      notifPanelOpen = false;
    }
  });

  function getNotifIcon(type) {
    var icons = {
      'event':  'fa-calendar-days text-blue-500',
      'task':   'fa-clipboard-list text-purple-500',
      'ticket': 'fa-ticket text-amber-500',
      'user':   'fa-user-plus text-emerald-500'
    };
    return icons[type] || 'fa-bell text-slate-400';
  }

  function getNotifBg(type) {
    var bgs = {
      'event':  'bg-blue-50 border-blue-100',
      'task':   'bg-purple-50 border-purple-100',
      'ticket': 'bg-amber-50 border-amber-100',
      'user':   'bg-emerald-50 border-emerald-100'
    };
    return bgs[type] || 'bg-slate-50 border-slate-100';
  }

  function renderNotifications(data) {
    var badge    = document.getElementById('notifBadge');
    var countEl  = document.getElementById('notifCount');
    var list     = document.getElementById('notifList');
    var markBtn  = document.getElementById('markReadBtn');

    // Update badge
    if (data.unread > 0) {
      badge.textContent = data.unread > 99 ? '99+' : data.unread;
      badge.classList.remove('hidden');
      badge.classList.add('flex');
      countEl.textContent = data.unread + ' new';
      countEl.classList.remove('hidden');
      markBtn.classList.remove('hidden');
    } else {
      badge.classList.add('hidden');
      badge.classList.remove('flex');
      countEl.classList.add('hidden');
      markBtn.classList.add('hidden');
    }

    // Empty state
    if (!data.items || data.items.length === 0) {
      list.innerHTML = '<div class="flex flex-col items-center justify-center py-10 text-center">'
        + '<div class="w-11 h-11 rounded-2xl bg-slate-100 border border-slate-200 flex items-center justify-center mb-2.5">'
        + '<i class="fas fa-bell-slash text-slate-300 text-lg"></i></div>'
        + '<p class="text-sm font-medium text-slate-400">No notifications yet</p>'
        + '<p class="text-[11px] text-slate-300 mt-0.5">You\'re all caught up</p></div>';
      return;
    }

    var html = '';
    for (var i = 0; i < data.items.length; i++) {
      var n = data.items[i];
      var unreadDot = n.is_read ? '' : '<span class="w-2 h-2 rounded-full bg-blue-500 shrink-0 animate-pulse"></span>';
      var bgCls     = n.is_read ? 'bg-white' : 'bg-blue-50/50';
      var link      = n.link || '#';

      html += '<a href="' + link + '" class="flex items-start gap-3 px-4 py-3 border-b border-slate-100/80 hover:bg-slate-50 transition-all ' + bgCls + '">'
        + '<div class="w-8 h-8 rounded-lg border ' + getNotifBg(n.type) + ' flex items-center justify-center shrink-0 mt-0.5">'
        + '<i class="fas ' + getNotifIcon(n.type) + ' text-xs"></i></div>'
        + '<div class="flex-1 min-w-0">'
        + '<div class="flex items-center gap-2">'
        + '<p class="text-xs font-semibold text-slate-700 truncate flex-1">' + n.title + '</p>'
        + unreadDot + '</div>'
        + '<p class="text-[11px] text-slate-500 mt-0.5 leading-relaxed" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">' + n.message + '</p>'
        + '<p class="text-[10px] font-mono text-slate-400 mt-1">' + n.time_ago + '</p>'
        + '</div></a>';
    }

    list.innerHTML = html;
  }

  function markAllRead() {
    fetch('{{ route("notifications.markRead") }}', {
      method: 'POST',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': '{{ csrf_token() }}'
      }
    }).then(function() {
      pollNotifications();
    }).catch(function() {});
  }

  function pollNotifications() {
    fetch('{{ route("notifications.poll") }}', { headers: { 'Accept': 'application/json' } })
      .then(function(res) { return res.json(); })
      .then(function(data) { renderNotifications(data); })
      .catch(function() {});
    setTimeout(pollNotifications, 10000);
  }
  pollNotifications();
</script>