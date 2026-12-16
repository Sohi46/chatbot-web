/**
 * TeleBot - Main Chat Widget Controller
 * PT. Teleport Data Persada
 */
class TeleBot {
    constructor(config = {}) {
        this.config = { ...TeleBotConfig, ...config };
        this.api = new TeleBotAPI(this.config);
        this.storage = new TeleBotStorage(this.config.storageKey, this.config.maxStoredMessages);
        this.ui = null;
        this.sessionId = null;
        this.isInitialized = false;
        this.isLiveMode = false;
        this.livePollInterval = null;
        this.lastMessageId = 0;
    }

    async init(containerId = 'telebot-container') {
        let container = document.getElementById(containerId);
        if (!container) {
            container = document.createElement('div');
            container.id = containerId;
            document.body.appendChild(container);
        }

        await this.loadSettings();
        if (this.config.enabled === false) {
            container.style.display = 'none';
            return;
        }

        this.config.darkMode = this.storage.getDarkMode();
        this.ui = new TeleBotUI(container, this.config);
        this.ui.render();
        if (this.config.primaryColor) {
            this.ui.applyPrimaryColor();
        }
        if (this.config.placeholder) {
            this.ui.elements.input.placeholder = this.config.placeholder;
        }
        if (this.config.whatsappUrl) {
            this.ui.setWhatsAppUrl(this.config.whatsappUrl);
        }
        this.ui.bindEvents({
            onSend: () => this.handleSend(),
            onDarkToggle: () => this.handleDarkToggle(),
            onPreChatSubmit: (meta) => this.startSession(meta),
            onRequestOperator: () => this.handleRequestOperator(),
        });

        const restored = await this.restoreSession();
        if (!restored) {
            this.ui.showPreChat(true);
        }
    }

    async loadSettings() {
        try {
            const settings = await this.api.getSettings();
            const enabled = settings.website_enabled ?? settings.widget_enabled ?? '1';
            this.config.enabled = !['0', 'false', 'off', 'no'].includes(String(enabled).toLowerCase());

            if (settings.widget_title) this.config.title = settings.widget_title;
            if (settings.widget_primary_color) {
                this.config.primaryColor = settings.widget_primary_color;
            }
            if (settings.widget_placeholder) {
                this.config.placeholder = settings.widget_placeholder;
            }
            if (settings.company_whatsapp) {
                this.config.whatsappUrl = toWaMeUrl(settings.company_whatsapp);
            }
        } catch (e) {
            console.warn('TeleBot: Gagal load settings', e);
            this.config.enabled = true;
        }
    }

    async restoreSession() {
        this.sessionId = this.storage.getSessionId();
        const messages = this.storage.getMessages();

        if (this.sessionId && messages.length > 0) {
            messages.forEach(msg => {
                const text = msg.content ?? msg.isi ?? '';
                if (!text) return;
                this.ui.addMessage(msg.role, text, {
                    action: msg.action,
                    intent: msg.intent,
                });
            });
            this.isInitialized = true;
            this.ui.showPreChat(false);

            // Cek apakah sesi saat ini sedang dalam mode live chat
            try {
                const pollData = await this.api.poll(this.sessionId, 0);
                if (pollData.status === 'escalated') {
                    this.isLiveMode = true;
                    this.ui.setLiveMode(true, pollData.operator_nama);
                    this.startLivePolling();
                }
            } catch (e) {}

            return true;
        }
        return false;
    }

    async startSession(meta = {}) {
        if (this.isInitialized) return;

        try {
            const result = await this.api.initSession(meta);
            this.sessionId = result.session_id;
            this.storage.setSessionId(this.sessionId);

            this.ui.showPreChat(false);

            if (result.greeting) {
                this.ui.addMessage('assistant', result.greeting);
                this.storage.saveMessage('assistant', result.greeting);
            }

            if (result.quick_replies) {
                this.ui.showQuickReplies(result.quick_replies);
            }

            this.isInitialized = true;
        } catch (e) {
            this.ui.showError('Gagal memulai sesi chat. Silakan refresh halaman.');
        }
    }

    async handleRequestOperator() {
        if (!this.isInitialized) {
            await this.startSession();
        }

        if (this.isLiveMode) {
            return;
        }

        this.ui.setLoading(true);
        this.ui.showTyping();

        try {
            const res = await this.api.requestOperator(this.sessionId);
            this.ui.hideTyping();
            this.isLiveMode = true;
            this.ui.setLiveMode(true, null);

            if (res.reply) {
                this.ui.addMessage('assistant', res.reply);
                this.storage.saveMessage('assistant', res.reply);
            }

            this.startLivePolling();
        } catch (e) {
            this.ui.hideTyping();
            this.ui.showError('Gagal meminta bantuan operator. Silakan coba lagi.');
        } finally {
            this.ui.setLoading(false);
        }
    }

    startLivePolling() {
        if (this.livePollInterval) clearInterval(this.livePollInterval);

        this.livePollInterval = setInterval(async () => {
            if (!this.sessionId || !this.isLiveMode) return;

            try {
                const data = await this.api.poll(this.sessionId, this.lastMessageId);
                
                if (data.status !== 'escalated' && this.isLiveMode) {
                    // Sesi selesai / dikembalikan ke bot
                    this.isLiveMode = false;
                    this.ui.setLiveMode(false);
                    this.stopLivePolling();
                } else if (data.operator_nama) {
                    this.ui.setLiveMode(true, data.operator_nama);
                }

                if (data.messages && data.messages.length > 0) {
                    data.messages.forEach(msg => {
                        if (msg.id > this.lastMessageId) {
                            this.lastMessageId = msg.id;
                        }
                        // Hanya tampilkan pesan dari assistant/operator/system yang belum disimpan
                        if (msg.peran !== 'user') {
                            this.ui.addMessage(msg.peran, msg.isi);
                            this.storage.saveMessage(msg.peran, msg.isi);
                        }
                    });
                }
            } catch (e) {
                console.warn('TeleBot: live poll error', e);
            }
        }, 3000);
    }

    stopLivePolling() {
        if (this.livePollInterval) {
            clearInterval(this.livePollInterval);
            this.livePollInterval = null;
        }
    }

    async handleSend() {
        const input = this.ui.elements.input;
        const message = input.value.trim();
        if (!message) return;

        input.value = '';
        this.ui.showQuickReplies([]);

        // Mulai sesi baru jika belum ada
        if (!this.isInitialized) {
            await this.startSession();
        }

        // Tampilkan pesan user di bubble chat
        this.ui.addMessage('user', message);
        this.storage.saveMessage('user', message);

        // Kirim pesan ke API backend
        this.ui.setLoading(true);
        this.ui.showTyping();

        try {
            const result = await this.api.sendMessage(this.sessionId, message);

            this.ui.hideTyping();

            if (result.is_live) {
                this.isLiveMode = true;
                this.ui.setLiveMode(true, result.operator_nama);
                if (result.reply) {
                    this.ui.addMessage('assistant', result.reply, {
                        action: result.action,
                        intent: result.intent,
                    });
                    this.storage.saveMessage('assistant', result.reply, {
                        intent: result.intent,
                        action: result.action,
                    });
                }
                this.startLivePolling();
            } else if (result.reply) {
                this.ui.addMessage('assistant', result.reply, {
                    action: result.action,
                    intent: result.intent,
                });
                this.storage.saveMessage('assistant', result.reply, {
                    intent: result.intent,
                    action: result.action,
                });

                if (result.quick_replies) {
                    this.ui.showQuickReplies(result.quick_replies);
                }
            }
        } catch (e) {
            this.ui.hideTyping();
            this.ui.showError(e.message || 'Gagal mengirim pesan. Silakan coba lagi.');
        } finally {
            this.ui.setLoading(false);
            this.ui.elements.input.focus();
        }
    }

    async sendMessage(message) {
        if (!message) return;
        this.ui.toggle(true);
        if (!this.isInitialized) {
            await this.startSession();
        }
        this.ui.elements.input.value = message;
        await this.handleSend();
    }

    handleDarkToggle() {
        const enabled = !this.config.darkMode;
        this.ui.toggleDarkMode(enabled);
        this.storage.setDarkMode(enabled);
    }

    open() {
        this.ui.toggle(true);
        if (!this.isInitialized) {
            this.ui.showPreChat(true);
        }
    }

    close() {
        this.ui.toggle(false);
    }

    clearHistory() {
        this.stopLivePolling();
        this.isLiveMode = false;
        this.storage.clearMessages();
        this.sessionId = null;
        this.isInitialized = false;
        this.ui.elements.messages.innerHTML = '';
        this.ui.showQuickReplies([]);
        this.ui.setLiveMode(false);
        this.ui.showPreChat(true);
    }
}

// Auto-init jika data attribute ada
document.addEventListener('DOMContentLoaded', async () => {
    const autoInit = document.querySelector('[data-telebot-auto]');
    if (autoInit) {
        const config = {};
        if (autoInit.dataset.telebotApi) config.apiUrl = autoInit.dataset.telebotApi;
        if (autoInit.dataset.telebotColor) config.primaryColor = autoInit.dataset.telebotColor;

        window.telebot = new TeleBot(config);
        await window.telebot.init();
    }
});
