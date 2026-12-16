/**
 * TeleBot Storage - localStorage untuk riwayat chat
 */
class TeleBotStorage {
    constructor(key, maxMessages = 100) {
        this.key = key;
        this.maxMessages = maxMessages;
    }

    getSessionId() {
        return localStorage.getItem(`${this.key}_session`);
    }

    setSessionId(id) {
        localStorage.setItem(`${this.key}_session`, id);
    }

    getMessages() {
        try {
            const raw = JSON.parse(localStorage.getItem(`${this.key}_messages`) || '[]');
            return raw.map((msg) => ({
                ...msg,
                content: msg.content ?? msg.isi ?? '',
            }));
        } catch {
            return [];
        }
    }

    saveMessage(role, isi, meta = {}) {
        const messages = this.getMessages();
        messages.push({
            role,
            content: isi,
            isi,
            timestamp: Date.now(),
            ...meta,
        });

        if (messages.length > this.maxMessages) {
            messages.splice(0, messages.length - this.maxMessages);
        }

        localStorage.setItem(`${this.key}_messages`, JSON.stringify(messages));
    }

    clearMessages() {
        localStorage.removeItem(`${this.key}_messages`);
        localStorage.removeItem(`${this.key}_session`);
    }

    getDarkMode() {
        return localStorage.getItem(`${this.key}_dark`) === 'true';
    }

    setDarkMode(enabled) {
        localStorage.setItem(`${this.key}_dark`, enabled ? 'true' : 'false');
    }
}
