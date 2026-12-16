/**
 * TeleBot UI - Rendering dan interaksi widget
 */
const TELEBOT_WHATSAPP_PATH = 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z';

class TeleBotUI {
    constructor(container, config) {
        this.container = container;
        this.config = config;
        this.isOpen = false;
        this.isTyping = false;
        this.elements = {};
        this.defaultWhatsAppUrl = config.whatsappUrl || toWaMeUrl('085155183049');
    }

    render() {
        const waUrl = this.escape(this.defaultWhatsAppUrl);
        this.container.innerHTML = `
            <div class="telebot-widget ${this.config.darkMode ? 'dark' : ''}" id="telebot-widget">
                <div class="telebot-chat-window" id="telebot-window">
                    <div class="telebot-header">
                        <div class="telebot-header-info">
                            <div class="telebot-avatar">🤖</div>
                            <div>
                                <div class="telebot-title">${this.escape(this.config.title)}</div>
                                <div class="telebot-subtitle">${this.escape(this.config.subtitle)}</div>
                            </div>
                        </div>
                        <div class="telebot-header-actions">
                            <button type="button" class="telebot-btn-icon" id="telebot-livechat" judul="Bicara dengan Operator CS" aria-label="Live Support">🎧</button>
                            <button type="button" class="telebot-btn-icon telebot-whatsapp" id="telebot-whatsapp" judul="Chat WhatsApp" aria-label="WhatsApp" data-url="${waUrl}">
                                <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                            </button>
                            <button class="telebot-btn-icon" id="telebot-dark-toggle" judul="Dark Mode">🌙</button>
                            <button class="telebot-btn-icon" id="telebot-close" judul="Tutup">✕</button>
                        </div>
                    </div>
                    <div class="telebot-messages" id="telebot-messages"></div>
                    <div class="telebot-quick-replies" id="telebot-quick-replies"></div>
                    
                    <!-- Pre-Chat Form Overlay -->
                    <div class="telebot-prechat hidden" id="telebot-prechat">
                        <div class="telebot-prechat-header">
                            <div class="telebot-prechat-badge">✨ Identifikasi Pelanggan</div>
                            <div class="telebot-prechat-title">Selamat Datang di TeleBot</div>
                            <div class="telebot-prechat-subtitle">Silakan pilih status pelanggan Anda:</div>
                        </div>
                        
                        <div class="telebot-type-tabs">
                            <button type="button" class="telebot-type-btn active" data-type="baru" id="telebot-tab-baru">
                                <span>🔵</span> Pelanggan Baru
                            </button>
                            <button type="button" class="telebot-type-btn" data-type="lama" id="telebot-tab-lama">
                                <span>🟢</span> Pelanggan Lama
                            </button>
                        </div>

                        <form class="telebot-prechat-form" id="telebot-prechat-form">
                            <div class="telebot-form-group">
                                <label for="telebot-prechat-name">Nama Lengkap *</label>
                                <input type="text" id="telebot-prechat-name" placeholder="Contoh: Budi Santoso" required autocomplete="name">
                            </div>

                            <div class="telebot-form-group">
                                <label for="telebot-prechat-phone">No. WhatsApp / HP</label>
                                <input type="tel" id="telebot-prechat-phone" placeholder="Contoh: 081234567890" autocomplete="tel">
                            </div>

                            <div class="telebot-form-group" id="telebot-group-idpel" style="display:none;">
                                <label for="telebot-prechat-idpel">ID Pelanggan (Jika Ada)</label>
                                <input type="text" id="telebot-prechat-idpel" placeholder="Contoh: TP-PLG-001">
                            </div>

                            <div class="telebot-form-group" id="telebot-group-address">
                                <label for="telebot-prechat-address">Alamat / Wilayah (Jalan, RT/RW)</label>
                                <input type="text" id="telebot-prechat-address" placeholder="Contoh: Jl. Raya Parung RT 02 RW 05">
                            </div>

                            <button type="submit" class="telebot-prechat-submit" id="telebot-prechat-submit">
                                <span>Mulai Obrolan</span> →
                            </button>
                            <button type="button" class="telebot-prechat-skip" id="telebot-prechat-skip">
                                Lewati dan Masuk sebagai Tamu
                            </button>
                        </form>
                    </div>

                    <div class="telebot-input-area">
                        <input type="text" id="telebot-input" placeholder="Ketik pesan Anda..." autocomplete="off">
                        <button id="telebot-send" class="telebot-send-btn" judul="Kirim">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
                        </button>
                    </div>
                    <div class="telebot-powered">Powered by TeleBot AI</div>
                </div>
                <button class="telebot-toggle" id="telebot-toggle">
                    <span class="telebot-toggle-icon">💬</span>
                    <span class="telebot-toggle-close">✕</span>
                </button>
            </div>
        `;

        this.elements = {
            widget: this.container.querySelector('#telebot-widget'),
            window: this.container.querySelector('#telebot-window'),
            messages: this.container.querySelector('#telebot-messages'),
            input: this.container.querySelector('#telebot-input'),
            sendBtn: this.container.querySelector('#telebot-send'),
            toggle: this.container.querySelector('#telebot-toggle'),
            closeBtn: this.container.querySelector('#telebot-close'),
            quickReplies: this.container.querySelector('#telebot-quick-replies'),
            darkToggle: this.container.querySelector('#telebot-dark-toggle'),
            whatsapp: this.container.querySelector('#telebot-whatsapp'),
            livechat: this.container.querySelector('#telebot-livechat'),
            avatar: this.container.querySelector('.telebot-avatar'),
            title: this.container.querySelector('.telebot-title'),
            subtitle: this.container.querySelector('.telebot-subtitle'),
            prechat: this.container.querySelector('#telebot-prechat'),
            tabBaru: this.container.querySelector('#telebot-tab-baru'),
            tabLama: this.container.querySelector('#telebot-tab-lama'),
            prechatForm: this.container.querySelector('#telebot-prechat-form'),
            prechatName: this.container.querySelector('#telebot-prechat-name'),
            prechatPhone: this.container.querySelector('#telebot-prechat-phone'),
            prechatIdPel: this.container.querySelector('#telebot-prechat-idpel'),
            prechatAddress: this.container.querySelector('#telebot-prechat-address'),
            groupIdPel: this.container.querySelector('#telebot-group-idpel'),
            groupAddress: this.container.querySelector('#telebot-group-address'),
            prechatSkip: this.container.querySelector('#telebot-prechat-skip'),
        };

        this.customerType = 'baru';
        this.applyPrimaryColor();
    }

    bindEvents(handlers) {
        this.elements.toggle.addEventListener('click', () => this.toggle());
        this.elements.closeBtn.addEventListener('click', () => this.toggle(false));
        this.elements.sendBtn.addEventListener('click', () => handlers.onSend());
        this.elements.input.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') handlers.onSend();
        });
        this.elements.darkToggle.addEventListener('click', () => handlers.onDarkToggle());

        this.elements.livechat?.addEventListener('click', (e) => {
            e.preventDefault();
            if (handlers.onRequestOperator) handlers.onRequestOperator();
        });

        // Tab Switching Pelanggan Baru / Lama
        this.elements.tabBaru?.addEventListener('click', () => this.setPreChatType('baru'));
        this.elements.tabLama?.addEventListener('click', () => this.setPreChatType('lama'));

        // Form Submit
        this.elements.prechatForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            const data = {
                name: this.elements.prechatName.value.trim(),
                phone: this.elements.prechatPhone.value.trim(),
                customer_type: this.customerType,
                customer_id: this.elements.prechatIdPel.value.trim(),
                address: this.elements.prechatAddress.value.trim(),
            };
            this.showPreChat(false);
            if (handlers.onPreChatSubmit) handlers.onPreChatSubmit(data);
        });

        // Skip button
        this.elements.prechatSkip?.addEventListener('click', () => {
            this.showPreChat(false);
            if (handlers.onPreChatSubmit) handlers.onPreChatSubmit({ customer_type: 'baru' });
        });

        this.elements.whatsapp?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            this.openWhatsApp(this.elements.whatsapp.dataset.url);
        });

        this.elements.messages.addEventListener('click', (e) => {
            const liveBtn = e.target.closest('button.telebot-livechat-btn');
            if (liveBtn) {
                e.preventDefault();
                e.stopPropagation();
                if (handlers.onRequestOperator) handlers.onRequestOperator();
                return;
            }
            const btn = e.target.closest('button.telebot-wa-btn');
            if (!btn) return;
            e.preventDefault();
            e.stopPropagation();
            this.openWhatsApp(btn.dataset.url);
        });
    }

    setLiveMode(isLive, operatorName = null) {
        if (!this.elements.title || !this.elements.subtitle || !this.elements.avatar) return;
        if (isLive) {
            this.elements.avatar.textContent = '🎧';
            this.elements.title.textContent = 'Live Support CS';
            this.elements.subtitle.textContent = operatorName ? `Dilayani oleh ${operatorName}` : 'Menghubungkan ke Operator...';
            if (this.elements.livechat) this.elements.livechat.style.opacity = '0.5';
        } else {
            this.elements.avatar.textContent = '🤖';
            this.elements.title.textContent = this.config.title || 'TeleBot AI';
            this.elements.subtitle.textContent = this.config.subtitle || 'Asisten Virtual';
            if (this.elements.livechat) this.elements.livechat.style.opacity = '1';
        }
    }

    setPreChatType(type) {
        this.customerType = type;
        if (type === 'lama') {
            this.elements.tabLama.classList.add('active');
            this.elements.tabBaru.classList.remove('active');
            this.elements.groupIdPel.style.display = 'flex';
            this.elements.groupAddress.style.display = 'none';
        } else {
            this.elements.tabBaru.classList.add('active');
            this.elements.tabLama.classList.remove('active');
            this.elements.groupIdPel.style.display = 'none';
            this.elements.groupAddress.style.display = 'flex';
        }
    }

    showPreChat(show = true) {
        if (show) {
            this.elements.prechat.classList.remove('hidden');
            setTimeout(() => this.elements.prechatName?.focus(), 150);
        } else {
            this.elements.prechat.classList.add('hidden');
            this.elements.input?.focus();
        }
    }

    openWhatsApp(url) {
        if (!url) return;
        window.location.assign(url);
    }

    toggle(forceState) {
        this.isOpen = forceState !== undefined ? forceState : !this.isOpen;
        this.elements.widget.classList.toggle('open', this.isOpen);
        if (this.isOpen) {
            this.elements.input.focus();
            this.scrollToBottom();
        }
    }

    addMessage(role, isi, options = {}) {
        const div = document.createElement('div');
        div.className = `telebot-message telebot-message-${role}`;

        const time = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        const waAction = this.resolveWhatsAppAction(options.action, isi, options.intent);
        const linkAction = this.resolveLinkAction(options.action);

        const bubble = document.createElement('div');
        bubble.className = 'telebot-message-bubble';
        bubble.innerHTML = this.formatContent(isi, { stripLinks: !!(waAction || linkAction) });

        if (linkAction) {
            bubble.appendChild(this.createLinkButton(linkAction));
        } else if (waAction) {
            bubble.appendChild(this.createWhatsAppButton(waAction));
        }

        if (role === 'assistant' && (options.intent === 'contact_inquiry' || options.intent === 'complaint' || options.action?.type === 'contact')) {
            bubble.appendChild(this.createLiveChatButton());
        }

        const timeEl = document.createElement('div');
        timeEl.className = 'telebot-message-time';
        timeEl.textContent = time;

        div.appendChild(bubble);
        div.appendChild(timeEl);
        this.elements.messages.appendChild(div);
        this.scrollToBottom();
    }

    createLinkButton(action) {
        const btn = document.createElement('a');
        btn.className = 'telebot-action-btn telebot-link-btn';
        btn.href = action.url;
        btn.target = '_blank';
        btn.rel = 'noopener noreferrer';

        const label = document.createElement('span');
        label.textContent = action.label || 'Buka Link';

        btn.appendChild(this.createOrderIcon(18));
        btn.appendChild(label);
        btn.appendChild(this.createExternalIcon(14));
        return btn;
    }

    createOrderIcon(size = 18) {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '2');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.setAttribute('width', String(size));
        svg.setAttribute('height', String(size));
        svg.setAttribute('aria-hidden', 'true');

        const paths = [
            'M9 11l3 3L22 4',
            'M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11',
        ];
        paths.forEach(d => {
            const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            path.setAttribute('d', d);
            svg.appendChild(path);
        });
        return svg;
    }

    createExternalIcon(size = 14) {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '2.2');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.setAttribute('width', String(size));
        svg.setAttribute('height', String(size));
        svg.setAttribute('aria-hidden', 'true');
        svg.classList.add('telebot-link-btn-arrow');

        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        path.setAttribute('d', 'M7 17L17 7M17 7H9M17 7v8');
        svg.appendChild(path);
        return svg;
    }

    resolveLinkAction(action) {
        if (action?.type === 'link' && action.url) {
            return action;
        }
        return null;
    }

    createLiveChatButton() {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'telebot-action-btn telebot-livechat-btn';
        btn.style.marginTop = '6px';
        btn.style.background = '#0284c7';
        btn.style.color = '#ffffff';
        btn.style.border = 'none';
        btn.style.borderRadius = '8px';
        btn.style.padding = '8px 12px';
        btn.style.fontWeight = '600';
        btn.style.cursor = 'pointer';
        btn.style.display = 'flex';
        btn.style.alignItems = 'center';
        btn.style.gap = '8px';
        btn.style.fontSize = '13px';
        btn.style.width = '100%';
        btn.style.justifyContent = 'center';
        btn.innerHTML = `
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>
            <span>🎧 Bicara dengan Operator CS</span>
        `;
        return btn;
    }

    createWhatsAppButton(action) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'telebot-action-btn telebot-wa-btn';
        btn.dataset.url = action.url;

        const label = document.createElement('span');
        label.textContent = action.label || 'Chat WhatsApp';

        btn.appendChild(this.createWhatsAppIcon(20));
        btn.appendChild(label);
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            this.openWhatsApp(action.url);
        });
        return btn;
    }

    createWhatsAppIcon(size = 20) {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'currentColor');
        svg.setAttribute('width', String(size));
        svg.setAttribute('height', String(size));
        svg.setAttribute('aria-hidden', 'true');

        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        path.setAttribute('d', TELEBOT_WHATSAPP_PATH);
        svg.appendChild(path);

        return svg;
    }

    resolveWhatsAppAction(action, isi, intent) {
        // Tombol WA hanya jika backend AI/NLP secara spesifik memintanya (action.type === 'whatsapp')
        if (action?.type === 'whatsapp' && action.url) {
            return {
                type: 'whatsapp',
                url: action.url,
                label: action.label || 'Chat WhatsApp CS',
            };
        }

        return null;
    }

    showTyping() {
        if (this.isTyping) return;
        this.isTyping = true;

        const div = document.createElement('div');
        div.className = 'telebot-message telebot-message-assistant telebot-typing-indicator';
        div.id = 'telebot-typing';
        div.innerHTML = `
            <div class="telebot-message-bubble">
                <span class="typing-dot"></span>
                <span class="typing-dot"></span>
                <span class="typing-dot"></span>
            </div>
        `;
        this.elements.messages.appendChild(div);
        this.scrollToBottom();
    }

    hideTyping() {
        this.isTyping = false;
        const el = document.getElementById('telebot-typing');
        if (el) el.remove();
    }

    showQuickReplies(replies) {
        this.elements.quickReplies.innerHTML = '';
        if (!replies || !replies.length) return;

        replies.forEach(text => {
            const btn = document.createElement('button');
            btn.className = 'telebot-quick-reply';
            btn.textContent = text;
            btn.addEventListener('click', () => {
                this.elements.input.value = text;
                this.elements.sendBtn.click();
            });
            this.elements.quickReplies.appendChild(btn);
        });
    }

    showError(message) {
        const div = document.createElement('div');
        div.className = 'telebot-error';
        div.textContent = message;
        this.elements.messages.appendChild(div);
        setTimeout(() => div.remove(), 5000);
        this.scrollToBottom();
    }

    setLoading(loading) {
        this.elements.sendBtn.disabled = loading;
        this.elements.input.disabled = loading;
    }

    toggleDarkMode(enabled) {
        this.elements.widget.classList.toggle('dark', enabled);
        this.config.darkMode = enabled;
    }

    scrollToBottom() {
        requestAnimationFrame(() => {
            this.elements.messages.scrollTop = this.elements.messages.scrollHeight;
        });
    }

    formatContent(text, options = {}) {
        if (!text) return '';

        let plain = String(text);
        if (options.stripLinks) {
            plain = plain.replace(/\[([^\]]+)\]\(https?:\/\/[^)]+\)/g, '$1');
            plain = plain.replace(/https?:\/\/wa\.me\/\d+/gi, '');
        }

        let html = this.escape(plain);
        html = html.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
        html = html.replace(/`([^`]+)`/g, '<code>$1</code>');
        return html.replace(/\n/g, '<br>');
    }

    escape(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    applyPrimaryColor() {
        this.container.style.setProperty('--telebot-primary', this.config.primaryColor);
    }

    setWhatsAppUrl(url) {
        if (!url) return;
        this.defaultWhatsAppUrl = url;
        if (this.elements.whatsapp) {
            this.elements.whatsapp.dataset.url = url;
        }
    }
}
