/**
 * TeleBot API Client
 */
class TeleBotAPI {
    constructor(config) {
        this.apiUrl = config.apiUrl;
    }

    async request(action, data = {}, method = 'POST') {
        const url = method === 'GET'
            ? `${this.apiUrl}?action=${action}&${new URLSearchParams(data)}`
            : `${this.apiUrl}?action=${action}`;

        const options = {
            method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        };

        if (method === 'POST') {
            options.body = JSON.stringify(data);
        }

        const response = await fetch(url, options);
        const raw = await response.text();
        let result;
        try {
            result = JSON.parse(raw);
        } catch {
            throw new Error('Server mengembalikan respons tidak valid. Periksa koneksi API atau log PHP.');
        }

        if (!result.success) {
            throw new Error(result.message || 'Request gagal');
        }

        return result.data;
    }

    initSession(meta = {}) {
        return this.request('chat.init', meta);
    }

    sendMessage(sessionId, message, meta = {}) {
        return this.request('chat.send', { session_id: sessionId, message, ...meta });
    }

    getHistory(sessionId) {
        return this.request('chat.history', { session_id: sessionId }, 'GET');
    }

    requestOperator(sessionId) {
        return this.request('chat.request_operator', { session_id: sessionId });
    }

    poll(sessionId, lastId = 0) {
        return this.request('chat.poll', { session_id: sessionId, last_id: lastId }, 'GET');
    }

    getSettings() {
        return this.request('chat.settings', {}, 'GET');
    }

    getFaqs() {
        return this.request('chat.faqs', {}, 'GET');
    }
}
