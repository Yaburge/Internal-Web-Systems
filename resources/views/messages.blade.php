<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover"/>
  <meta name="csrf-token" content="{{ csrf_token() }}"/>
  <title>PRO 8 ITMS - Messages</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Roboto+Mono:wght@400;500&family=Nunito:wght@600;700;800&family=Open+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
  <style>
    html, body { height: 100%; overflow: hidden; }
    .chat-layout { height: calc(100dvh - 64px); }
    @supports not (height: 100dvh) {
      .chat-layout { height: calc(100vh - 64px); }
    }
    .conv-item { transition: all 0.12s ease; border-left: 3px solid transparent; }
    .conv-item:hover { background: #f8fafd; border-left-color: #c5d5f5; }
    .conv-item.active { background: #eef3fd; border-left-color: #3b82f6; }
    .bubble-out { background: #3b82f6; color: white; border-radius: 18px 18px 4px 18px; }
    .bubble-in  { background: #ffffff; color: #1f2937; border-radius: 18px 18px 18px 4px; border: 1px solid #dbe5f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
    .gc-avatar  { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .msg-input { resize: none; max-height: 120px; overflow-y: auto; }
    .msg-input:focus { outline: none; }
    .emoji-grid { display: grid; grid-template-columns: repeat(8,1fr); gap: 3px; }
    .emoji-btn  { font-size:17px; padding:4px; border-radius:6px; cursor:pointer; transition:background 0.1s; text-align:center; }
    .emoji-btn:hover { background:#f0f4fa; }
    ::-webkit-scrollbar { width:4px; height:4px; }
    ::-webkit-scrollbar-track { background:transparent; }
    ::-webkit-scrollbar-thumb { background:#dbe5f0; border-radius:4px; }
    ::-webkit-scrollbar-thumb:hover { background:#c0cedf; }
  </style>
</head>
<body class="bg-surface text-slate-800 min-h-screen font-body antialiased">

@include('partials.nav')

<div class="chat-layout flex mt-16 overflow-hidden">

  {{-- ── LEFT SIDEBAR ── --}}
  <aside id="chatSidebar" class="w-full md:w-72 md:shrink-0 bg-white border-r border-slate-200 flex flex-col overflow-hidden">

    <div class="px-4 pt-5 pb-3 border-b border-slate-200">
      <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-display font-bold text-blue-900">Messages</h2>
        @if($canSend)
        <button onclick="openNewChatModal()" title="New message"
          class="w-8 h-8 rounded-lg bg-blue-600 hover:bg-blue-500 flex items-center justify-center text-white transition-all shadow shadow-blue-200">
          <i class="fas fa-plus text-xs"></i>
        </button>
        @endif
      </div>
      <div class="relative">
        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
        <input type="text" id="convSearch" placeholder="Search conversations…" oninput="renderSidebar()"
          class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-8 pr-4 py-2 text-sm placeholder-slate-400 focus:outline-none focus:border-blue-400 focus:ring-1 focus:ring-blue-400/20 transition-all"/>
      </div>
    </div>

    <div class="flex items-center border-b border-slate-200 px-2 pt-2">
      <button onclick="switchTab('all')"    id="tab-all"    class="flex-1 py-2 text-xs font-mono font-semibold rounded-t-lg transition-all text-blue-600 border-b-2 border-blue-500 bg-blue-50">All</button>
      <button onclick="switchTab('group')"  id="tab-group"  class="flex-1 py-2 text-xs font-mono font-semibold rounded-t-lg transition-all text-slate-500 border-b-2 border-transparent hover:text-slate-700">Group</button>
      <button onclick="switchTab('direct')" id="tab-direct" class="flex-1 py-2 text-xs font-mono font-semibold rounded-t-lg transition-all text-slate-500 border-b-2 border-transparent hover:text-slate-700">Direct</button>
    </div>

    <div id="convList" class="flex-1 overflow-y-auto py-1"></div>
  </aside>

  {{-- ── MAIN CHAT AREA ── --}}
  <main id="chatMain" class="hidden md:flex flex-1 flex-col overflow-hidden bg-surface">

    <!-- Empty state -->
    <div id="emptyState" class="flex-1 flex flex-col items-center justify-center text-center px-8 animate-fade-up">
      <div class="w-20 h-20 rounded-3xl bg-blue-50 border border-blue-100 flex items-center justify-center mb-4">
        <i class="fas fa-comments text-blue-400 text-3xl"></i>
      </div>
      <h3 class="text-lg font-display font-bold text-slate-700 mb-1">Select a conversation</h3>
      <p class="text-sm text-slate-400 max-w-xs">Choose the group channel or a direct message.</p>
      @if($canSend)
      <button onclick="openNewChatModal()" class="mt-5 px-5 py-2.5 bg-blue-600 hover:bg-blue-500 rounded-xl text-sm font-semibold text-white shadow shadow-blue-200 transition-all">
        <i class="fas fa-plus text-xs mr-1.5"></i> New Message
      </button>
      @endif
    </div>

    <!-- Active chat -->
    <div id="activeChat" class="hidden flex-col flex-1 overflow-hidden">

      <!-- Chat header -->
      <div class="bg-white border-b border-slate-200 px-3 sm:px-5 py-3 flex items-center justify-between shrink-0 gap-2">
        <div class="flex items-center gap-2 sm:gap-3 min-w-0">
          <button onclick="goBack()" title="Back"
            class="md:hidden w-8 h-8 shrink-0 rounded-lg bg-slate-100 active:bg-slate-200 flex items-center justify-center text-slate-500 transition-all">
            <i class="fas fa-arrow-left text-xs"></i>
          </button>
          <div id="chatAvatar" class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl flex items-center justify-center shrink-0 text-sm font-bold text-white"></div>
          <div class="min-w-0">
            <div class="flex items-center gap-2">
              <h3 id="chatName" class="font-display font-bold text-slate-900 text-sm truncate"></h3>
              <span id="chatBadge" class="hidden text-[9px] font-mono font-semibold px-2 py-0.5 rounded-full text-white shrink-0"></span>
            </div>
            <p id="chatSub" class="text-xs text-slate-400 mt-0.5 font-mono truncate"></p>
          </div>
        </div>
        <button onclick="toggleInfo()" title="Details"
          class="hidden md:flex w-8 h-8 shrink-0 rounded-lg bg-slate-100 hover:bg-slate-200 items-center justify-center text-slate-500 transition-all">
          <i class="fas fa-circle-info text-xs"></i>
        </button>
      </div>

      <!-- Messages area -->
      <div id="messagesArea" class="flex-1 min-h-0 overflow-y-auto px-5 py-4 space-y-3"></div>

      @if($canSend)
      <!-- Input area -->
      <div class="bg-white border-t border-slate-200 px-4 py-3 shrink-0">
        <!-- File preview bar -->
        <div id="filePreview" style="display:none" class="mb-2">
          <div class="flex items-center gap-2 bg-blue-50 border border-blue-200 rounded-xl px-3 py-2">
            <i id="filePreviewIcon" class="fas fa-file text-blue-500 text-xs shrink-0"></i>
            <span id="filePreviewName" class="text-xs font-medium text-blue-700 truncate flex-1"></span>
            <span id="filePreviewSize" class="text-[10px] font-mono text-blue-400 shrink-0"></span>
            <button onclick="clearAttachment()" class="w-5 h-5 rounded-full bg-blue-100 hover:bg-blue-200 flex items-center justify-center text-blue-600 transition-all shrink-0">
              <i class="fas fa-xmark text-[9px]"></i>
            </button>
          </div>
        </div>
        <div class="flex items-end gap-2">
          <textarea id="msgInput" rows="1"
            class="msg-input flex-1 bg-slate-50 border border-slate-200 rounded-2xl px-4 py-2.5 text-sm text-slate-900 placeholder-slate-400 transition-all focus:border-blue-400 focus:ring-1 focus:ring-blue-400/20"
            placeholder="Type a message…"
            onkeydown="handleKey(event)"
            oninput="autoResize(this)"></textarea>

          <!-- Attach file -->
          <div class="shrink-0 mb-0.5">
            <input type="file" id="fileInput" class="hidden"
              accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
              onchange="handleFileSelect(this)">
            <button onclick="document.getElementById('fileInput').click()" title="Attach file"
              class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 hover:text-blue-600 transition-all">
              <i class="fas fa-paperclip text-sm"></i>
            </button>
          </div>

          <!-- Emoji -->
          <div class="relative shrink-0 mb-0.5">
            <button onclick="toggleEmoji()" title="Emoji"
              class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 hover:text-yellow-500 transition-all">
              <i class="fas fa-face-smile text-sm"></i>
            </button>
            <div id="emojiPicker" class="hidden absolute bottom-12 right-0 bg-white border border-slate-200 rounded-2xl shadow-2xl p-3 z-30 animate-pop-in" style="width:min(288px,calc(100vw - 2rem))">
              <p class="text-[10px] font-mono text-slate-400 mb-2 uppercase tracking-wider">Quick picks</p>
              <div class="emoji-grid">
                <span class="emoji-btn" onclick="insertEmoji('😊')">😊</span><span class="emoji-btn" onclick="insertEmoji('👍')">👍</span>
                <span class="emoji-btn" onclick="insertEmoji('🎉')">🎉</span><span class="emoji-btn" onclick="insertEmoji('🔥')">🔥</span>
                <span class="emoji-btn" onclick="insertEmoji('❤️')">❤️</span><span class="emoji-btn" onclick="insertEmoji('😂')">😂</span>
                <span class="emoji-btn" onclick="insertEmoji('🤝')">🤝</span><span class="emoji-btn" onclick="insertEmoji('✅')">✅</span>
                <span class="emoji-btn" onclick="insertEmoji('⚠️')">⚠️</span><span class="emoji-btn" onclick="insertEmoji('📋')">📋</span>
                <span class="emoji-btn" onclick="insertEmoji('💡')">💡</span><span class="emoji-btn" onclick="insertEmoji('🚀')">🚀</span>
                <span class="emoji-btn" onclick="insertEmoji('😅')">😅</span><span class="emoji-btn" onclick="insertEmoji('🙏')">🙏</span>
                <span class="emoji-btn" onclick="insertEmoji('💬')">💬</span><span class="emoji-btn" onclick="insertEmoji('📌')">📌</span>
                <span class="emoji-btn" onclick="insertEmoji('🔒')">🔒</span><span class="emoji-btn" onclick="insertEmoji('📧')">📧</span>
                <span class="emoji-btn" onclick="insertEmoji('🖥️')">🖥️</span><span class="emoji-btn" onclick="insertEmoji('📞')">📞</span>
                <span class="emoji-btn" onclick="insertEmoji('⏰')">⏰</span><span class="emoji-btn" onclick="insertEmoji('👀')">👀</span>
                <span class="emoji-btn" onclick="insertEmoji('💪')">💪</span><span class="emoji-btn" onclick="insertEmoji('🤔')">🤔</span>
              </div>
            </div>
          </div>

          <button onclick="sendMessage()"
            class="w-9 h-9 rounded-xl bg-blue-600 hover:bg-blue-500 active:scale-95 flex items-center justify-center text-white shadow shadow-blue-200 transition-all shrink-0 mb-0.5">
            <i class="fas fa-paper-plane text-sm"></i>
          </button>
        </div>
      </div>
      @endif

    </div>
  </main>

  {{-- ── RIGHT INFO PANEL ── --}}
  <aside id="infoPanel" class="hidden w-72 shrink-0 bg-white border-l border-slate-200 flex-col overflow-y-auto">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">
      <h4 class="font-display font-bold text-slate-800 text-sm">Details</h4>
      <button onclick="toggleInfo()" class="w-7 h-7 rounded-lg bg-slate-100 flex items-center justify-center text-slate-500 text-xs">
        <i class="fas fa-times"></i>
      </button>
    </div>
    <div id="infoPanelContent" class="flex-1 px-5 py-4 space-y-5 overflow-y-auto"></div>
  </aside>
</div>

{{-- ── NEW CHAT MODAL ── --}}
@if($canSend)
<div id="newChatModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 backdrop-blur-sm">
  <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl w-full max-w-md mx-4 animate-slide-in">
    <div class="flex items-center justify-between px-6 py-5 border-b border-slate-100">
      <div>
        <h3 class="font-display font-bold text-slate-900">New Message</h3>
        <p class="text-xs text-slate-400 mt-0.5">Start a direct message with someone</p>
      </div>
      <button onclick="toggleModal('newChatModal')" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 text-xl leading-none">&times;</button>
    </div>
    <div class="px-6 py-5">
      <div class="relative mb-4">
        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
        <input type="text" id="userSearchInput" placeholder="Filter by name or role…" oninput="searchUsers()"
          class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-8 pr-4 py-2.5 text-sm placeholder-slate-400 focus:outline-none focus:border-blue-400 transition-all"/>
      </div>
      <div id="userSearchResults" class="space-y-1 max-h-64 overflow-y-auto">
        <p class="text-xs text-slate-400 text-center py-4">Start typing to find users…</p>
      </div>
    </div>
  </div>
</div>
@endif

@include('partials.nav-logout-script')

<script>
// ═══════════════════════
//  BOOTSTRAP DATA
// ═══════════════════════
const CSRF     = document.querySelector('meta[name="csrf-token"]').content;
const BASE_URL = '{{ rtrim(url('/'), '/') }}';
const CAN_SEND = {{ $canSend ? 'true' : 'false' }};
@php
  $myAvatarUrl = \Illuminate\Support\Facades\Storage::disk('local')->exists('avatars/' . auth()->id() . '.jpg')
    ? route('profile.avatar.serve', ['userId' => auth()->id()])
    : null;
@endphp
const ME = {
  id:          {{ auth()->id() }},
  name:        {!! json_encode(auth()->user()->profile->fullname ?? auth()->user()->username) !!},
  avatar:      '{{ strtoupper(substr(trim(auth()->user()->profile->fullname ?? auth()->user()->username), 0, 2)) }}',
  avatarColor: '{{ $myAvatarColor }}',
  avatarUrl:   {!! json_encode($myAvatarUrl) !!},
  role:        {!! json_encode(auth()->user()->usertype->name ?? '') !!},
};

let CONVERSATIONS = {!! json_encode($conversations) !!};

// ═══════════════════════
//  AVATAR HELPER
// ═══════════════════════
function avatarEl(avatarUrl, initials, colorClass, sizeClass) {
  if (avatarUrl) {
    return `<img src="${esc(avatarUrl)}" alt="" class="${sizeClass} rounded-full object-cover shrink-0">`;
  }
  return `<div class="${sizeClass} rounded-full bg-gradient-to-br ${colorClass} flex items-center justify-center text-white text-xs font-bold shrink-0">${esc(initials)}</div>`;
}

// ═══════════════════════
//  STATE
// ═══════════════════════
let activeConvId  = null;  // 0 = All Staff group, userId = DM
let activeTab     = 'all';
let infoPanelOpen = false;
let emojiOpen     = false;
let lastMsgId     = 0;
let pollTimer     = null;
let userCache     = {};
let allUsers      = [];
let selectedFile  = null;

// ═══════════════════════
//  UTILS
// ═══════════════════════
function esc(str) {
  return String(str ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>');
}
function toggleModal(id) {
  const el = document.getElementById(id);
  if (!el) return;
  el.classList.toggle('hidden');
  el.classList.toggle('flex');
}
async function openNewChatModal() {
  document.getElementById('userSearchInput').value = '';
  document.getElementById('userSearchResults').innerHTML =
    '<p class="text-xs text-slate-400 text-center py-4"><i class="fas fa-spinner fa-spin mr-1"></i>Loading…</p>';
  toggleModal('newChatModal');
  try {
    const res = await fetch(`${BASE_URL}/messages/users`, { headers: { 'Accept': 'application/json' } });
    allUsers = await res.json();
    allUsers.forEach(u => { userCache[u.id] = u; });
    renderUserList(allUsers);
  } catch(e) {
    document.getElementById('userSearchResults').innerHTML =
      '<p class="text-xs text-red-400 text-center py-4">Failed to load users.</p>';
  }
}

// ═══════════════════════
//  TABS
// ═══════════════════════
function switchTab(tab) {
  activeTab = tab;
  ['all','group','direct'].forEach(t => {
    document.getElementById('tab-' + t).className = t === tab
      ? 'flex-1 py-2 text-xs font-mono font-semibold rounded-t-lg transition-all text-blue-600 border-b-2 border-blue-500 bg-blue-50'
      : 'flex-1 py-2 text-xs font-mono font-semibold rounded-t-lg transition-all text-slate-500 border-b-2 border-transparent hover:text-slate-700';
  });
  renderSidebar();
}

// ═══════════════════════
//  SIDEBAR
// ═══════════════════════
function renderSidebar() {
  const list = document.getElementById('convList');
  const q    = (document.getElementById('convSearch').value || '').toLowerCase().trim();

  const filtered = CONVERSATIONS.filter(c => {
    return (activeTab === 'all' || c.type === activeTab) && (!q || c.name.toLowerCase().includes(q));
  });

  if (!filtered.length) {
    list.innerHTML = `<div class="flex flex-col items-center justify-center py-12 text-center px-4">
      <i class="fas fa-comment-slash text-slate-300 text-2xl mb-2"></i>
      <p class="text-xs text-slate-400">No conversations found.</p>
    </div>`;
    return;
  }

  list.innerHTML = filtered.map(c => {
    const isActive = c.id === activeConvId;
    const preview  = c.lastSender ? `${c.lastSender}: ${c.lastText}` : c.lastText;
    const av       = c.type === 'group'
      ? `<div class="w-11 h-11 rounded-xl gc-avatar flex items-center justify-center text-white text-lg shrink-0">${esc(c.icon || '💬')}</div>`
      : (c.avatarUrl
          ? `<img src="${esc(c.avatarUrl)}" alt="" class="w-11 h-11 rounded-xl object-cover shrink-0">`
          : `<div class="w-11 h-11 rounded-xl bg-gradient-to-br ${c.avatarColor} flex items-center justify-center text-white text-sm font-bold shrink-0">${esc(c.name.slice(0,2).toUpperCase())}</div>`);

    return `<div class="conv-item px-3 py-3 cursor-pointer flex items-center gap-3 ${isActive ? 'active' : ''}" onclick="openConversation(${c.id})">
      ${av}
      <div class="flex-1 min-w-0">
        <div class="flex items-center justify-between gap-1 mb-0.5">
          <p class="text-sm font-semibold text-slate-800 truncate">${esc(c.name)}</p>
          <span class="text-[10px] font-mono text-slate-400 shrink-0">${esc(c.lastTime)}</span>
        </div>
        <p class="text-xs text-slate-400 truncate">${esc(preview)}</p>
      </div>
    </div>`;
  }).join('');
}

// ═══════════════════════
//  MOBILE BACK
// ═══════════════════════
function goBack() {
  document.getElementById('chatSidebar').classList.remove('hidden');
  const cm = document.getElementById('chatMain');
  cm.classList.add('hidden');
  cm.classList.remove('flex');
  if (infoPanelOpen) toggleInfo();
}

// ═══════════════════════
//  OPEN CONVERSATION
// ═══════════════════════
async function openConversation(id) {
  activeConvId = id;
  lastMsgId    = 0;

  const conv = CONVERSATIONS.find(c => c.id === id);
  if (!conv) return;

  // On mobile: hide sidebar, show main
  if (window.innerWidth < 768) {
    document.getElementById('chatSidebar').classList.add('hidden');
    const cm = document.getElementById('chatMain');
    cm.classList.remove('hidden');
    cm.classList.add('flex');
  }

  document.getElementById('emptyState').classList.add('hidden');
  document.getElementById('emptyState').classList.remove('flex');
  const ac = document.getElementById('activeChat');
  ac.classList.remove('hidden');
  ac.classList.add('flex');

  // Header
  const avEl = document.getElementById('chatAvatar');
  if (conv.type === 'group') {
    avEl.outerHTML; // replaced below
    const newEl = document.createElement('div');
    newEl.id        = 'chatAvatar';
    newEl.textContent = conv.icon || '💬';
    newEl.className = 'w-10 h-10 rounded-xl gc-avatar flex items-center justify-center shrink-0 text-lg';
    document.getElementById('chatAvatar')?.replaceWith(newEl);
  } else if (conv.avatarUrl) {
    const img = document.createElement('img');
    img.id        = 'chatAvatar';
    img.src       = conv.avatarUrl;
    img.alt       = '';
    img.className = 'w-10 h-10 rounded-xl object-cover shrink-0';
    document.getElementById('chatAvatar')?.replaceWith(img);
  } else {
    const newEl = document.createElement('div');
    newEl.id          = 'chatAvatar';
    newEl.textContent = conv.name.slice(0,2).toUpperCase();
    newEl.className   = `w-10 h-10 rounded-xl bg-gradient-to-br ${conv.avatarColor} flex items-center justify-center shrink-0 text-sm font-bold text-white`;
    document.getElementById('chatAvatar')?.replaceWith(newEl);
  }

  const badge = document.getElementById('chatBadge');
  badge.textContent = conv.type === 'group' ? 'GROUP' : 'DIRECT';
  badge.className   = `text-[9px] font-mono font-semibold px-2 py-0.5 rounded-full text-white ${conv.type === 'group' ? 'bg-violet-500' : 'bg-blue-500'}`;
  badge.classList.remove('hidden');

  document.getElementById('chatName').textContent = conv.name;
  document.getElementById('chatSub').textContent  = conv.description || '';

  document.getElementById('messagesArea').innerHTML =
    `<div class="flex justify-center py-6"><div class="text-xs font-mono text-slate-400">Loading messages…</div></div>`;

  conv.unread = 0;
  renderSidebar();
  if (infoPanelOpen) renderInfoPanel();

  const url = id === 0
    ? `${BASE_URL}/messages/group`
    : `${BASE_URL}/messages/direct/${id}`;

  try {
    const res  = await fetch(url, { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF } });
    const data = await res.json();
    lastMsgId  = data.last_id || 0;
    renderMessages(data.messages || []);
  } catch(e) {
    document.getElementById('messagesArea').innerHTML =
      `<div class="flex justify-center py-6"><p class="text-xs text-red-400">Failed to load messages.</p></div>`;
  }
}

// ═══════════════════════
//  RENDER MESSAGES
// ═══════════════════════
function renderMessages(msgs) {
  const area  = document.getElementById('messagesArea');
  const conv  = CONVERSATIONS.find(c => c.id === activeConvId);
  const isGC  = conv?.type === 'group';
  let lastDate = null;

  if (!msgs.length) {
    area.innerHTML = `<div class="flex flex-col items-center justify-center py-16 text-center">
      <i class="fas fa-comment-dots text-slate-200 text-3xl mb-3"></i>
      <p class="text-sm text-slate-400">No messages yet. Say hello! 👋</p>
    </div>`;
    return;
  }

  area.innerHTML = msgs.map(msg => buildMsgHtml(msg, isGC, lastDate, d => { lastDate = d; })).join('');
  scrollToBottom();
}

function buildMsgHtml(msg, isGC, lastDateRef, setDate) {
  let html = '';

  if (msg.date !== lastDateRef) {
    setDate(msg.date);
    html += `<div class="flex items-center gap-3 my-2">
      <div class="flex-1 h-px bg-slate-200"></div>
      <span class="text-[10px] font-mono text-slate-400 bg-surface px-2 shrink-0">${esc(msg.date)}</span>
      <div class="flex-1 h-px bg-slate-200"></div>
    </div>`;
  }

  if (msg.isMe) {
    html += `<div class="flex justify-end items-end gap-2 animate-msg-in" data-msg-id="${msg.id}">
      <div class="max-w-xs lg:max-w-md">
        <div class="bubble-out px-4 py-2.5">${buildBubbleContent(msg, true)}</div>
        <div class="flex items-center justify-end gap-1 mt-1">
          <span class="text-[10px] font-mono text-slate-400">${esc(msg.time)}</span>
          <i class="fas fa-check-double text-[9px] text-blue-400"></i>
        </div>
      </div>
      ${avatarEl(ME.avatarUrl, ME.avatar, ME.avatarColor, 'w-8 h-8 mb-5')}
    </div>`;
  } else {
    html += `<div class="flex items-end gap-2 animate-msg-in" data-msg-id="${msg.id}">
      ${avatarEl(msg.sender.avatarUrl, msg.sender.avatar, msg.sender.avatarColor, 'w-8 h-8 mb-5')}
      <div class="max-w-xs lg:max-w-md">
        ${isGC ? `<div class="flex items-center gap-1.5 mb-1">
          <span class="text-xs font-semibold text-slate-700">${esc(msg.sender.name)}</span>
          <span class="text-[9px] font-mono text-slate-400">${esc(msg.sender.role)}</span>
        </div>` : ''}
        <div class="bubble-in px-4 py-2.5">${buildBubbleContent(msg, false)}</div>
        <span class="text-[10px] font-mono text-slate-400 mt-1 block">${esc(msg.time)}</span>
      </div>
    </div>`;
  }
  return html;
}

function appendMessage(msg) {
  const area  = document.getElementById('messagesArea');
  const conv  = CONVERSATIONS.find(c => c.id === activeConvId);
  const isGC  = conv?.type === 'group';

  if (area.querySelector('.fa-comment-dots')) area.innerHTML = '';

  const lastDateEl = area.querySelector('[data-date]');
  const lastDate   = lastDateEl ? lastDateEl.dataset.date : null;

  let capturedDate = lastDate;
  const html = buildMsgHtml(msg, isGC, capturedDate, d => { capturedDate = d; });

  const tmp = document.createElement('div');
  tmp.innerHTML = html;
  while (tmp.firstChild) area.appendChild(tmp.firstChild);
  scrollToBottom();
}

function scrollToBottom() {
  const area = document.getElementById('messagesArea');
  setTimeout(() => { area.scrollTop = area.scrollHeight; }, 50);
}

function buildAttachmentHtml(file, isMe) {
  const ext   = (file.ext || '').toLowerCase();
  const isImg = ['jpg','jpeg','png'].includes(ext);

  if (isImg) {
    return `<a href="${esc(file.url)}" target="_blank" class="block mt-1">
      <img src="${esc(file.url)}" alt="${esc(file.name)}" class="max-w-[220px] max-h-52 rounded-xl object-cover shadow-sm" loading="lazy">
    </a>`;
  }

  const iconMap = {
    pdf:  'fa-file-pdf text-red-400',
    doc:  'fa-file-word text-blue-400',  docx: 'fa-file-word text-blue-400',
    xls:  'fa-file-excel text-green-400', xlsx: 'fa-file-excel text-green-400',
    ppt:  'fa-file-powerpoint text-orange-400', pptx: 'fa-file-powerpoint text-orange-400',
  };
  const icon      = iconMap[ext] || 'fa-file text-slate-400';
  const pillClass = isMe
    ? 'bg-white/20 border-white/30 text-white hover:bg-white/30'
    : 'bg-slate-100 border-slate-200 text-slate-700 hover:bg-slate-200';

  return `<a href="${esc(file.url)}" target="_blank"
    class="flex items-center gap-2 mt-1 px-3 py-2 rounded-xl border ${pillClass} text-xs font-medium transition-all">
    <i class="fas ${icon} shrink-0"></i>
    <span class="truncate max-w-[160px]">${esc(file.name)}</span>
    <i class="fas fa-download text-[9px] shrink-0 opacity-70 ml-auto"></i>
  </a>`;
}

function buildBubbleContent(msg, isMe) {
  let html = '';
  if (msg.body) html += `<div class="text-sm leading-relaxed${msg.file ? ' mb-2' : ''}">${esc(msg.body)}</div>`;
  if (msg.file) html += buildAttachmentHtml(msg.file, isMe);
  return html;
}

// ═══════════════════════
//  SEND MESSAGE
// ═══════════════════════
async function sendMessage() {
  if (!CAN_SEND) return;
  const input = document.getElementById('msgInput');
  const text  = input.value.trim();
  if (!text && !selectedFile) return;
  if (activeConvId === null) return;

  const url = activeConvId === 0
    ? `${BASE_URL}/messages/group/send`
    : `${BASE_URL}/messages/direct/${activeConvId}/send`;

  const formData = new FormData();
  if (text)         formData.append('body', text);
  if (selectedFile) formData.append('attachment', selectedFile);

  input.value = '';
  autoResize(input);
  clearAttachment();

  try {
    const res  = await fetch(url, {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
      body: formData,
    });
    const data = await res.json();
    if (data.message) {
      lastMsgId = data.message.id;
      appendMessage(data.message);
      updateSidebarPreview(activeConvId, data.message);
    }
  } catch(e) { console.error(e); }
}

function handleKey(e) {
  if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
}
function autoResize(el) {
  el.style.height = 'auto';
  el.style.height = Math.min(el.scrollHeight, 120) + 'px';
}

function handleFileSelect(input) {
  if (!input.files.length) { clearAttachment(); return; }
  selectedFile = input.files[0];
  const ext    = selectedFile.name.split('.').pop().toLowerCase();
  const iconMap = {
    jpg:'fa-image', jpeg:'fa-image', png:'fa-image',
    pdf:'fa-file-pdf',
    doc:'fa-file-word', docx:'fa-file-word',
    xls:'fa-file-excel', xlsx:'fa-file-excel',
    ppt:'fa-file-powerpoint', pptx:'fa-file-powerpoint',
  };
  document.getElementById('filePreviewIcon').className =
    `fas ${iconMap[ext] || 'fa-file'} text-blue-500 text-xs shrink-0`;
  document.getElementById('filePreviewName').textContent = selectedFile.name;
  document.getElementById('filePreviewSize').textContent = formatFileSize(selectedFile.size);
  document.getElementById('filePreview').style.display  = 'block';
}

function clearAttachment() {
  selectedFile = null;
  const fi = document.getElementById('fileInput');
  if (fi) fi.value = '';
  document.getElementById('filePreview').style.display = 'none';
}

function formatFileSize(bytes) {
  if (bytes < 1024)    return bytes + ' B';
  if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
  return (bytes / 1048576).toFixed(1) + ' MB';
}

// ═══════════════════════
//  EMOJI
// ═══════════════════════
function toggleEmoji() {
  emojiOpen = !emojiOpen;
  document.getElementById('emojiPicker').classList.toggle('hidden', !emojiOpen);
}
function insertEmoji(e) {
  const input = document.getElementById('msgInput');
  const pos   = input.selectionStart || input.value.length;
  input.value = input.value.slice(0, pos) + e + input.value.slice(pos);
  input.selectionStart = input.selectionEnd = pos + e.length;
  input.focus();
  autoResize(input);
  emojiOpen = false;
  document.getElementById('emojiPicker').classList.add('hidden');
}

// ═══════════════════════
//  INFO PANEL
// ═══════════════════════
function toggleInfo() {
  infoPanelOpen = !infoPanelOpen;
  const panel = document.getElementById('infoPanel');
  panel.classList.toggle('hidden', !infoPanelOpen);
  panel.classList.toggle('flex', infoPanelOpen);
  if (infoPanelOpen) renderInfoPanel();
}
function renderInfoPanel() {
  const conv = CONVERSATIONS.find(c => c.id === activeConvId);
  if (!conv) return;
  const content = document.getElementById('infoPanelContent');

  if (conv.type === 'group') {
    content.innerHTML = `
      <div class="flex flex-col items-center text-center pt-2 pb-4 border-b border-slate-100">
        <div class="w-16 h-16 rounded-2xl gc-avatar flex items-center justify-center text-4xl mb-3 shadow">🏢</div>
        <h4 class="font-display font-bold text-slate-900 text-sm">All Staff</h4>
        <p class="text-xs font-mono text-slate-400 mt-0.5">Company-wide channel</p>
      </div>`;
  } else {
    content.innerHTML = `
      <div class="flex flex-col items-center text-center pt-2 pb-4 border-b border-slate-100">
        ${conv.avatarUrl
          ? `<img src="${esc(conv.avatarUrl)}" alt="" class="w-16 h-16 rounded-2xl object-cover shadow mb-3">`
          : `<div class="w-16 h-16 rounded-2xl bg-gradient-to-br ${conv.avatarColor} flex items-center justify-center text-white text-xl font-bold shadow mb-3">${esc(conv.name.slice(0,2).toUpperCase())}</div>`
        }
        <h4 class="font-display font-bold text-slate-900 text-sm">${esc(conv.name)}</h4>
        <p class="text-xs font-mono text-slate-400 mt-0.5">${esc(conv.description)}</p>
      </div>`;
  }
}

// ═══════════════════════
//  NEW DM — USER LIST
// ═══════════════════════
const ROLE_ORDER  = ['superadmin', 'admin', 'event_manager', 'it_personnel'];
const ROLE_LABELS = { superadmin: 'Super Admin', admin: 'Admin', event_manager: 'Event Manager', it_personnel: 'IT Personnel' };

function renderUserList(users) {
  const container = document.getElementById('userSearchResults');
  if (!users.length) {
    container.innerHTML = '<p class="text-xs text-slate-400 text-center py-4">No users found.</p>';
    return;
  }
  // Group by role
  const groups = {};
  users.forEach(u => {
    const key = u.role || 'other';
    if (!groups[key]) groups[key] = [];
    groups[key].push(u);
  });
  let html = '';
  ROLE_ORDER.forEach(role => {
    if (!groups[role]?.length) return;
    html += `<div class="mb-3">
      <p class="text-[10px] font-mono font-semibold text-slate-400 uppercase tracking-wider px-1 mb-1">${esc(ROLE_LABELS[role] || role)}</p>
      ${groups[role].map(u => `
        <div class="flex items-center gap-3 p-2.5 rounded-xl hover:bg-slate-50 active:bg-slate-100 cursor-pointer transition-all" onclick="startDM(${u.id})">
          ${u.avatarUrl ? `<img src="${esc(u.avatarUrl)}" alt="" class="w-9 h-9 rounded-xl object-cover shrink-0">` : `<div class="w-9 h-9 rounded-xl bg-gradient-to-br ${u.avatarColor} flex items-center justify-center text-white text-sm font-bold shrink-0">${esc(u.avatar)}</div>`}
          <div class="flex-1 min-w-0">
            <p class="text-sm font-semibold text-slate-800 truncate">${esc(u.name)}</p>
            <p class="text-xs font-mono text-slate-400">${esc(ROLE_LABELS[u.role] || u.role)}</p>
          </div>
          <i class="fas fa-chevron-right text-slate-300 text-xs shrink-0"></i>
        </div>`).join('')}
    </div>`;
  });
  container.innerHTML = html;
}

function searchUsers() {
  const q = document.getElementById('userSearchInput').value.trim().toLowerCase();
  if (!q) { renderUserList(allUsers); return; }
  renderUserList(allUsers.filter(u =>
    u.name.toLowerCase().includes(q) ||
    (ROLE_LABELS[u.role] || u.role || '').toLowerCase().includes(q)
  ));
}

function startDM(userId) {
  toggleModal('newChatModal');
  const existing = CONVERSATIONS.find(c => c.type === 'direct' && c.id === userId);
  if (existing) { openConversation(userId); return; }

  const u = userCache[userId];
  if (!u) return;

  CONVERSATIONS.push({
    id: userId, type: 'direct', name: u.name, description: u.role,
    icon: null, unread: 0, lastSender: '', lastText: 'No messages yet',
    lastTime: '', updatedAt: 0, avatarColor: u.avatarColor, userId, online: false,
  });
  renderSidebar();
  openConversation(userId);
}

// ═══════════════════════
//  SIDEBAR PREVIEW
// ═══════════════════════
function updateSidebarPreview(convId, msg) {
  const conv = CONVERSATIONS.find(c => c.id === convId);
  if (!conv) return;
  conv.lastSender = 'You';
  conv.lastText   = msg.body ? msg.body.slice(0, 40) : (msg.file ? '📎 ' + msg.file.name : '');
  conv.lastTime   = msg.time;
  if (conv.type === 'direct') {
    const idx = CONVERSATIONS.indexOf(conv);
    if (idx > 1) { CONVERSATIONS.splice(idx, 1); CONVERSATIONS.splice(1, 0, conv); }
  }
  renderSidebar();
}

// ═══════════════════════
//  POLLING
// ═══════════════════════
async function poll() {
  if (activeConvId === null) { pollTimer = setTimeout(poll, 3000); return; }

  try {
    const isGroup = activeConvId === 0;
    let url = `${BASE_URL}/messages/poll?type=${isGroup ? 'group' : 'direct'}&after=${lastMsgId}`;
    if (!isGroup) url += `&user_id=${activeConvId}`;

    const res  = await fetch(url, { headers: { 'Accept': 'application/json' } });
    const data = await res.json();

    if (data.new_messages?.length) {
      data.new_messages.forEach(msg => {
        if (!document.querySelector(`[data-msg-id="${msg.id}"]`)) appendMessage(msg);
      });
      lastMsgId = data.last_id;

      const conv = CONVERSATIONS.find(c => c.id === activeConvId);
      if (conv) {
        const last = data.new_messages[data.new_messages.length - 1];
        conv.lastSender = last.isMe ? 'You' : last.sender.name.split(' ')[0];
        conv.lastText   = last.body ? last.body.slice(0, 40) : (last.file ? '📎 ' + last.file.name : '');
        conv.lastTime   = last.time;
        renderSidebar();
      }
    }
  } catch(e) { console.error(e); }

  pollTimer = setTimeout(poll, 3000);
}

// ═══════════════════════
//  OUTSIDE CLICK
// ═══════════════════════
document.addEventListener('click', e => {
  if (CAN_SEND && emojiOpen && !e.target.closest('[onclick="toggleEmoji()"]') && !e.target.closest('#emojiPicker')) {
    emojiOpen = false;
    document.getElementById('emojiPicker').classList.add('hidden');
  }
  ['newChatModal', 'logoutModal'].forEach(id => {
    const el = document.getElementById(id);
    if (el && !el.classList.contains('hidden') && e.target === el) toggleModal(id);
  });
});

renderSidebar();
poll();
</script>
</body>
</html>
