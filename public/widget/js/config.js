/**
 * TeleBot Chat Widget - Configuration (Laravel)
 */
function toWaMeUrl(phone, fallback = '6285155183049') {
    let digits = String(phone || '').replace(/\D/g, '');
    if (!digits) {
        digits = String(fallback).replace(/\D/g, '');
    }
    if (digits.startsWith('0')) {
        digits = '62' + digits.slice(1);
    } else if (!digits.startsWith('62')) {
        digits = '62' + digits;
    }
    return `https://wa.me/${digits}`;
}

const TeleBotConfig = {
    apiUrl: (typeof document !== 'undefined' && document.querySelector('[data-telebot-api]')?.dataset?.telebotApi)
        || ((typeof document !== 'undefined' && document.currentScript)
            ? new URL('../../api/telebot', document.currentScript.src).href
            : '/chatbot_Web/api/telebot'),
    primaryColor: '#0066CC',
    title: 'TeleBot',
    subtitle: 'PT. Teleport Data Persada',
    whatsappUrl: toWaMeUrl('085155183049'),
    position: 'bottom-right',
    darkMode: false,
    storageKey: 'telebot_chat_history_v2',
    maxStoredMessages: 100,
};
