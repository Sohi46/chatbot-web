@extends('admin.layout')

@section('title', 'Live Chat Operator')
@section('heading', 'Live Chat Operator')
@section('subtitle', 'Workspace pelayanan obrolan langsung (real-time) dengan pengunjung website.')

@push('head')
<style>
.livechat-container {
    display: flex;
    height: calc(100vh - 140px);
    min-height: 550px;
    background: #ffffff;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04);
    overflow: hidden;
}
.livechat-sidebar {
    width: 340px;
    min-width: 300px;
    border-right: 1px solid #e2e8f0;
    display: flex;
    flex-direction: column;
    background: #f8fafc;
}
.livechat-search-wrap {
    padding: 12px 14px;
    border-bottom: 1px solid #e2e8f0;
    background: #ffffff;
}
.livechat-search-input {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 13px;
    background: #f8fafc;
    outline: none;
    transition: border-color .2s;
}
.livechat-search-input:focus {
    border-color: #0284c7;
    background: #ffffff;
}
.livechat-tabs {
    display: flex;
    padding: 6px 10px;
    gap: 6px;
    background: #f1f5f9;
    border-bottom: 1px solid #e2e8f0;
}
.livechat-tab-btn {
    flex: 1;
    padding: 6px 4px;
    font-size: 11px;
    font-weight: 600;
    text-align: center;
    border: none;
    background: transparent;
    color: #64748b;
    border-radius: 6px;
    cursor: pointer;
    transition: all .2s;
}
.livechat-tab-btn.active {
    background: #ffffff;
    color: #0f172a;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
}
.livechat-session-list {
    flex: 1;
    overflow-y: auto;
    padding: 6px;
}
.livechat-session-item {
    display: flex;
    gap: 12px;
    padding: 12px;
    border-radius: 8px;
    cursor: pointer;
    margin-bottom: 4px;
    transition: background-color .15s;
    position: relative;
    background: #ffffff;
    border: 1px solid #f1f5f9;
}
.livechat-session-item:hover {
    background: #f1f5f9;
}
.livechat-session-item.active {
    background: #e0f2fe;
    border-color: #bae6fd;
}
.livechat-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, #0284c7, #0369a1);
    color: #ffffff;
    font-weight: 700;
    font-size: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.livechat-avatar.waiting {
    background: linear-gradient(135deg, #ef4444, #b91c1c);
    animation: pulse-red 2s infinite;
}
@keyframes pulse-red {
    0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.4); }
    70% { box-shadow: 0 0 0 8px rgba(239, 68, 68, 0); }
    100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
}
.livechat-item-body {
    flex: 1;
    min-width: 0;
}
.livechat-item-header {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    margin-bottom: 3px;
}
.livechat-item-name {
    font-weight: 600;
    font-size: 13px;
    color: #0f172a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.livechat-item-time {
    font-size: 11px;
    color: #94a3b8;
    flex-shrink: 0;
}
.livechat-item-preview {
    font-size: 12px;
    color: #64748b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-bottom: 4px;
}
.livechat-item-badges {
    display: flex;
    gap: 4px;
    flex-wrap: wrap;
}
.live-badge {
    font-size: 10px;
    font-weight: 600;
    padding: 2px 6px;
    border-radius: 4px;
    text-transform: uppercase;
}
.live-badge-waiting {
    background: #fee2e2;
    color: #b91c1c;
}
.live-badge-accepted {
    background: #dcfce7;
    color: #15803d;
}
.live-badge-bot {
    background: #f1f5f9;
    color: #475569;
}

/* Chat Main Area */
.livechat-main {
    flex: 1;
    display: flex;
    flex-direction: column;
    background: #ffffff;
    position: relative;
}
.livechat-header {
    padding: 12px 18px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #ffffff;
}
.livechat-header-info {
    display: flex;
    align-items: center;
    gap: 12px;
}
.livechat-user-title {
    font-weight: 700;
    font-size: 15px;
    color: #0f172a;
}
.livechat-user-sub {
    font-size: 12px;
    color: #64748b;
    display: flex;
    gap: 8px;
}
.livechat-header-actions {
    display: flex;
    gap: 8px;
}
.livechat-messages-container {
    flex: 1;
    overflow-y: auto;
    padding: 18px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    background: #f8fafc;
}
.chat-bubble-row {
    display: flex;
    flex-direction: column;
    max-width: 75%;
}
.chat-bubble-row.user {
    align-self: flex-start;
}
.chat-bubble-row.assistant,
.chat-bubble-row.operator {
    align-self: flex-end;
}
.chat-bubble-row.system {
    align-self: center;
    max-width: 85%;
    margin: 6px 0;
}
.chat-sender-label {
    font-size: 11px;
    font-weight: 600;
    color: #64748b;
    margin-bottom: 3px;
}
.chat-bubble-row.assistant .chat-sender-label,
.chat-bubble-row.operator .chat-sender-label {
    text-align: right;
    color: #0284c7;
}
.chat-bubble {
    padding: 10px 14px;
    border-radius: 12px;
    font-size: 13px;
    line-height: 1.5;
    position: relative;
    word-break: break-word;
}
.chat-bubble-row.user .chat-bubble {
    background: #ffffff;
    color: #1e293b;
    border: 1px solid #e2e8f0;
    border-bottom-left-radius: 2px;
}
.chat-bubble-row.assistant .chat-bubble {
    background: linear-gradient(135deg, #0284c7, #0369a1);
    color: #ffffff;
    border-bottom-right-radius: 2px;
}
.chat-bubble-row.operator .chat-bubble {
    background: linear-gradient(135deg, #059669, #047857);
    color: #ffffff;
    border-bottom-right-radius: 2px;
}
.chat-bubble-row.system .chat-bubble {
    background: #f1f5f9;
    color: #475569;
    font-size: 12px;
    padding: 6px 14px;
    border-radius: 20px;
    border: 1px solid #e2e8f0;
    text-align: center;
}
.chat-time {
    font-size: 10px;
    opacity: 0.75;
    margin-top: 4px;
    display: block;
}
.chat-bubble-row.assistant .chat-time,
.chat-bubble-row.operator .chat-time {
    text-align: right;
    color: rgba(255, 255, 255, 0.85);
}
.chat-bubble-row.user .chat-time {
    color: #94a3b8;
}

/* Footer / Input Area */
.livechat-footer {
    padding: 12px 18px;
    border-top: 1px solid #e2e8f0;
    background: #ffffff;
}
.canned-responses-bar {
    display: flex;
    gap: 6px;
    overflow-x: auto;
    padding-bottom: 8px;
    margin-bottom: 8px;
}
.canned-chip {
    font-size: 11px;
    background: #f1f5f9;
    color: #334155;
    padding: 4px 10px;
    border-radius: 14px;
    border: 1px solid #e2e8f0;
    white-space: nowrap;
    cursor: pointer;
    transition: all .15s;
}
.canned-chip:hover {
    background: #e2e8f0;
    border-color: #cbd5e1;
}
.livechat-input-box {
    display: flex;
    gap: 10px;
    align-items: flex-end;
}
.livechat-textarea {
    flex: 1;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 10px 12px;
    font-size: 13px;
    resize: none;
    height: 42px;
    max-height: 120px;
    outline: none;
    font-family: inherit;
    transition: border-color .2s;
}
.livechat-textarea:focus {
    border-color: #0284c7;
}
.livechat-send-btn {
    background: #0284c7;
    color: #ffffff;
    border: none;
    border-radius: 8px;
    padding: 10px 18px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: background-color .15s;
}
.livechat-send-btn:hover {
    background: #0369a1;
}
.livechat-send-btn:disabled {
    background: #94a3b8;
    cursor: not-allowed;
}

/* Empty State */
.livechat-empty-state {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: #94a3b8;
    padding: 24px;
    text-align: center;
}
.livechat-empty-icon {
    width: 64px;
    height: 64px;
    margin-bottom: 12px;
    color: #cbd5e1;
}
</style>
@endpush

@section('content')
<div class="livechat-container">
    <!-- Sidebar: Daftar Percakapan -->
    <aside class="livechat-sidebar">
        <div class="livechat-search-wrap">
            <input type="text" id="sessionSearch" class="livechat-search-input" placeholder="Cari nama, nomor HP, IP...">
        </div>
        <div class="livechat-tabs">
            <button type="button" class="livechat-tab-btn active" data-filter="all">Semua</button>
            <button type="button" class="livechat-tab-btn" data-filter="waiting">
                Menunggu <span id="tabWaitingBadge" style="display:none; color:#ef4444;">(0)</span>
            </button>
            <button type="button" class="livechat-tab-btn" data-filter="accepted">Dilayani</button>
        </div>
        <div class="livechat-session-list" id="sessionList">
            <div style="text-align:center; padding:20px; color:#94a3b8; font-size:12px;">Memuat percakapan...</div>
        </div>
    </aside>

    <!-- Main Chat Workspace -->
    <main class="livechat-main" id="chatMain">
        <!-- Empty Placeholder -->
        <div class="livechat-empty-state" id="emptyState">
            <svg class="livechat-empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/>
            </svg>
            <h3 style="font-size:16px; font-weight:600; color:#475569; margin-bottom:4px;">Pilih Percakapan</h3>
            <p style="font-size:13px; max-width:320px;">Pilih salah satu sesi di sebelah kiri untuk mulai melayani atau mengambil alih chat pengunjung.</p>
        </div>

        <!-- Active Chat Screen (Hidden by default) -->
        <div id="activeChatWrap" style="display: none; flex: 1; display: flex; flex-direction: column; height: 100%;">
            <!-- Header -->
            <div class="livechat-header">
                <div class="livechat-header-info">
                    <div class="livechat-avatar" id="currentAvatar">U</div>
                    <div>
                        <div class="livechat-user-title" id="currentUserName">Pengunjung</div>
                        <div class="livechat-user-sub">
                            <span id="currentUserPhone">-</span> • 
                            <span id="currentUserIp">-</span> • 
                            <span id="currentUserStatus" class="live-badge live-badge-waiting">Menunggu</span>
                        </div>
                    </div>
                </div>
                <div class="livechat-header-actions">
                    <button type="button" id="btnTakeover" class="btn btn-primary btn-sm" style="background:#0284c7; border:none; color:#fff; padding:6px 12px; border-radius:6px; font-size:12px; font-weight:600; cursor:pointer;">
                        Ambil Alih Chat
                    </button>
                    <button type="button" id="btnCloseSession" class="btn btn-sm" style="background:#f1f5f9; border:1px solid #cbd5e1; color:#334155; padding:6px 12px; border-radius:6px; font-size:12px; font-weight:600; cursor:pointer;">
                        Selesaikan / Kembalikan ke Bot
                    </button>
                </div>
            </div>

            <!-- Messages Stream -->
            <div class="livechat-messages-container" id="messagesContainer">
                <!-- Messages will be populated here -->
            </div>

            <!-- Footer / Input -->
            <div class="livechat-footer">
                <!-- Canned Responses / Quick Reply Templates -->
                <div class="canned-responses-bar">
                    <span class="canned-chip" data-text="Halo! Selamat datang di Teleport.Net. Ada yang bisa kami bantu?">👋 Salam Pembuka</span>
                    <span class="canned-chip" data-text="Mohon ditunggu sebentar ya kak, kami sedang memeriksa sistem koneksi Anda.">⏳ Cek Sistem</span>
                    <span class="canned-chip" data-text="Bisa diinfokan nomor ID Pelanggan atau nomor HP yang terdaftar untuk pengecekan lebih lanjut?">🔍 Minta ID Pelanggan</span>
                    <span class="canned-chip" data-text="Silakan coba restart modem Anda selama 1-2 menit, lalu nyalakan kembali.">🔄 Saran Restart</span>
                    <span class="canned-chip" data-text="Terima kasih telah menghubungi Customer Support Teleport.Net. Semoga layanannya memuaskan!">✨ Penutup</span>
                </div>
                <form id="replyForm" class="livechat-input-box">
                    <textarea id="replyInput" class="livechat-textarea" placeholder="Ketik balasan ke pengunjung (Tekan Enter untuk kirim, Shift+Enter untuk baris baru)..."></textarea>
                    <button type="submit" id="btnSendReply" class="livechat-send-btn">
                        <span>Kirim</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </main>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const csrfToken = '{{ csrf_token() }}';
    let currentSessionId = null;
    let allSessions = [];
    let currentFilter = 'all';
    let pollInterval = null;
    let lastAudioAlertTime = 0;

    // Elements
    const sessionListEl = document.getElementById('sessionList');
    const sessionSearchEl = document.getElementById('sessionSearch');
    const emptyStateEl = document.getElementById('emptyState');
    const activeChatWrapEl = document.getElementById('activeChatWrap');
    const messagesContainerEl = document.getElementById('messagesContainer');
    const replyFormEl = document.getElementById('replyForm');
    const replyInputEl = document.getElementById('replyInput');
    const btnSendReplyEl = document.getElementById('btnSendReply');
    const btnTakeoverEl = document.getElementById('btnTakeover');
    const btnCloseSessionEl = document.getElementById('btnCloseSession');
    const tabWaitingBadgeEl = document.getElementById('tabWaitingBadge');

    // Header elements
    const currentAvatarEl = document.getElementById('currentAvatar');
    const currentUserNameEl = document.getElementById('currentUserName');
    const currentUserPhoneEl = document.getElementById('currentUserPhone');
    const currentUserIpEl = document.getElementById('currentUserIp');
    const currentUserStatusEl = document.getElementById('currentUserStatus');

    // Suara notifikasi (Web Audio API Synthesizer - tidak perlu file eksternal)
    function playNotificationSound() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(587.33, ctx.currentTime); // D5
            osc.frequency.setValueAtTime(880, ctx.currentTime + 0.12); // A5
            gain.gain.setValueAtTime(0.15, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.4);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.4);
        } catch (e) {}
    }

    // Filter tab clicks
    document.querySelectorAll('.livechat-tab-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.livechat-tab-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            currentFilter = this.getAttribute('data-filter');
            renderSessionList();
        });
    });

    // Search filter
    sessionSearchEl.addEventListener('input', function() {
        renderSessionList();
    });

    // Load active sessions
    function loadSessions(isBackground = false) {
        fetch('{{ route("admin.livechat.sessions") }}')
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    allSessions = res.sessions || [];
                    const pendingCount = res.pendingCount || 0;

                    // Update badge di navbar dan tab
                    if (tabWaitingBadgeEl) {
                        if (pendingCount > 0) {
                            tabWaitingBadgeEl.textContent = '(' + pendingCount + ')';
                            tabWaitingBadgeEl.style.display = 'inline';
                        } else {
                            tabWaitingBadgeEl.style.display = 'none';
                        }
                    }

                    const navBadge = document.getElementById('liveChatNavBadge');
                    if (navBadge) {
                        navBadge.textContent = pendingCount;
                        navBadge.style.display = pendingCount > 0 ? 'inline-block' : 'none';
                    }

                    // Bunyikan notifikasi jika ada chat menunggu baru
                    if (pendingCount > 0 && Date.now() - lastAudioAlertTime > 15000 && !isBackground) {
                        playNotificationSound();
                        lastAudioAlertTime = Date.now();
                    }

                    renderSessionList();

                    // Jika sesi yang aktif sedang dibuka, reload messagenya
                    if (currentSessionId) {
                        loadMessages(currentSessionId, true);
                    }
                }
            })
            .catch(err => console.error(err));
    }

    function renderSessionList() {
        const query = sessionSearchEl.value.toLowerCase().trim();
        const filtered = allSessions.filter(s => {
            const matchQuery = !query || 
                (s.nama_pengunjung && s.nama_pengunjung.toLowerCase().includes(query)) ||
                (s.hp_pengunjung && s.hp_pengunjung.toLowerCase().includes(query)) ||
                (s.alamat_ip && s.alamat_ip.toLowerCase().includes(query));

            let matchFilter = true;
            if (currentFilter === 'waiting') {
                matchFilter = s.status === 'escalated' && s.live_status !== 'accepted';
            } else if (currentFilter === 'accepted') {
                matchFilter = s.status === 'escalated' && s.live_status === 'accepted';
            }

            return matchQuery && matchFilter;
        });

        if (filtered.length === 0) {
            sessionListEl.innerHTML = '<div style="text-align:center; padding:30px 10px; color:#94a3b8; font-size:12px;">Tidak ada percakapan pada filter ini.</div>';
            return;
        }

        sessionListEl.innerHTML = filtered.map(s => {
            const isSelected = currentSessionId === s.kode_sesi;
            const isWaiting = s.status === 'escalated' && s.live_status !== 'accepted';
            const isAccepted = s.status === 'escalated' && s.live_status === 'accepted';
            const initial = (s.nama_pengunjung || 'P').charAt(0).toUpperCase();

            let badgeHtml = '';
            if (isWaiting) {
                badgeHtml = '<span class="live-badge live-badge-waiting">Menunggu CS</span>';
            } else if (isAccepted) {
                badgeHtml = '<span class="live-badge live-badge-accepted">Dilayani (' + (s.operator_nama || 'CS') + ')</span>';
            } else {
                badgeHtml = '<span class="live-badge live-badge-bot">Chat AI</span>';
            }

            const lastText = s.last_message ? (s.last_message.isi || '') : 'Belum ada pesan';

            return `
                <div class="livechat-session-item ${isSelected ? 'active' : ''}" onclick="selectSession('${s.kode_sesi}')">
                    <div class="livechat-avatar ${isWaiting ? 'waiting' : ''}">${initial}</div>
                    <div class="livechat-item-body">
                        <div class="livechat-item-header">
                            <span class="livechat-item-name">${s.nama_pengunjung}</span>
                            <span class="livechat-item-time">${s.last_message ? s.last_message.waktu : ''}</span>
                        </div>
                        <div class="livechat-item-preview">${escapeHtml(lastText)}</div>
                        <div class="livechat-item-badges">
                            ${badgeHtml}
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    window.selectSession = function(kodeSesi) {
        currentSessionId = kodeSesi;
        renderSessionList();
        loadMessages(kodeSesi, false);
    };

    function loadMessages(kodeSesi, silent = false) {
        fetch('{{ url("admin/live-chat/api/messages") }}/' + kodeSesi)
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    if (!silent) {
                        emptyStateEl.style.display = 'none';
                        activeChatWrapEl.style.display = 'flex';
                    }

                    const session = res.session;
                    currentUserNameEl.textContent = session.nama_pengunjung;
                    currentUserPhoneEl.textContent = '📞 ' + session.hp_pengunjung;
                    currentUserIpEl.textContent = '🌐 ' + (session.alamat_ip || '-');
                    currentAvatarEl.textContent = (session.nama_pengunjung || 'P').charAt(0).toUpperCase();

                    const isWaiting = session.status === 'escalated' && session.live_status !== 'accepted';
                    const isAccepted = session.status === 'escalated' && session.live_status === 'accepted';

                    if (isWaiting) {
                        currentUserStatusEl.className = 'live-badge live-badge-waiting';
                        currentUserStatusEl.textContent = 'Menunggu Operator';
                        btnTakeoverEl.style.display = 'inline-block';
                        btnTakeoverEl.textContent = 'Ambil Alih Chat';
                    } else if (isAccepted) {
                        currentUserStatusEl.className = 'live-badge live-badge-accepted';
                        currentUserStatusEl.textContent = 'Dilayani oleh ' + (session.operator_nama || 'Operator');
                        btnTakeoverEl.style.display = 'none';
                    } else {
                        currentUserStatusEl.className = 'live-badge live-badge-bot';
                        currentUserStatusEl.textContent = 'Mode Bot AI';
                        btnTakeoverEl.style.display = 'inline-block';
                        btnTakeoverEl.textContent = 'Alihkan ke Live Chat';
                    }

                    renderMessages(res.messages || []);
                }
            })
            .catch(err => console.error(err));
    }

    function renderMessages(messages) {
        const isAtBottom = messagesContainerEl.scrollHeight - messagesContainerEl.scrollTop <= messagesContainerEl.clientHeight + 100;

        messagesContainerEl.innerHTML = messages.map(msg => {
            const isUser = msg.peran === 'user';
            const isOperator = msg.penyedia_ai === 'operator';
            const isSystem = msg.peran === 'system';

            let rowClass = 'chat-bubble-row ';
            let senderName = '';

            if (isSystem) {
                rowClass += 'system';
            } else if (isUser) {
                rowClass += 'user';
                senderName = 'Pengunjung';
            } else if (isOperator) {
                rowClass += 'operator';
                senderName = 'Operator (CS)';
            } else {
                rowClass += 'assistant';
                senderName = 'AI TeleBot';
            }

            if (isSystem) {
                return `
                    <div class="${rowClass}">
                        <div class="chat-bubble">${escapeHtml(msg.isi)}</div>
                    </div>
                `;
            }

            return `
                <div class="${rowClass}">
                    <span class="chat-sender-label">${senderName}</span>
                    <div class="chat-bubble">
                        ${formatMessageText(msg.isi)}
                        <span class="chat-time">${msg.dibuat_pada || ''}</span>
                    </div>
                </div>
            `;
        }).join('');

        if (isAtBottom) {
            messagesContainerEl.scrollTop = messagesContainerEl.scrollHeight;
        }
    }

    // Takeover Button
    btnTakeoverEl.addEventListener('click', function() {
        if (!currentSessionId) return;
        btnTakeoverEl.disabled = true;
        btnTakeoverEl.textContent = 'Menghubungkan...';

        fetch('{{ url("admin/live-chat/api/takeover") }}/' + currentSessionId, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            }
        })
        .then(res => res.json())
        .then(res => {
            btnTakeoverEl.disabled = false;
            if (res.success) {
                loadSessions();
                loadMessages(currentSessionId);
            }
        })
        .catch(err => {
            btnTakeoverEl.disabled = false;
            console.error(err);
        });
    });

    // Close Session Button
    btnCloseSessionEl.addEventListener('click', function() {
        if (!currentSessionId) return;
        if (!confirm('Akhiri sesi live chat ini dan kembalikan kontrol ke asisten Bot AI?')) return;

        fetch('{{ url("admin/live-chat/api/close") }}/' + currentSessionId, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ action: 'bot' })
        })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                loadSessions();
                loadMessages(currentSessionId);
            }
        })
        .catch(err => console.error(err));
    });

    // Send reply from operator
    replyFormEl.addEventListener('submit', function(e) {
        e.preventDefault();
        const text = replyInputEl.value.trim();
        if (!text || !currentSessionId) return;

        btnSendReplyEl.disabled = true;
        replyInputEl.value = '';

        fetch('{{ url("admin/live-chat/api/send") }}/' + currentSessionId, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ message: text })
        })
        .then(res => res.json())
        .then(res => {
            btnSendReplyEl.disabled = false;
            if (res.success) {
                loadMessages(currentSessionId, true);
                loadSessions(true);
                replyInputEl.focus();
            }
        })
        .catch(err => {
            btnSendReplyEl.disabled = false;
            console.error(err);
        });
    });

    // Enter to send, Shift+Enter for newline
    replyInputEl.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            replyFormEl.dispatchEvent(new Event('submit'));
        }
    });

    // Canned Response chips click
    document.querySelectorAll('.canned-chip').forEach(chip => {
        chip.addEventListener('click', function() {
            const text = this.getAttribute('data-text');
            replyInputEl.value = text;
            replyInputEl.focus();
        });
    });

    function escapeHtml(str) {
        if (!str) return '';
        return str
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function formatMessageText(text) {
        if (!text) return '';
        let escaped = escapeHtml(text);
        // Simple bold markdown **text**
        escaped = escaped.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
        // Newlines
        escaped = escaped.replace(/\n/g, '<br>');
        return escaped;
    }

    // Initial load & Polling tiap 3 detik
    loadSessions();
    pollInterval = setInterval(function() {
        loadSessions(true);
    }, 3000);
});
</script>
@endpush
@endsection
