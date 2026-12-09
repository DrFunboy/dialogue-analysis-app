export const severities = [
    { value: 1, label: 'Низкая' },
    { value: 2, label: 'Средняя' },
    { value: 3, label: 'Высокая' },
];

export const outcomes = { purchased: 'Купил', lost: 'Не купил' };

const dateTime = new Intl.DateTimeFormat('ru-RU', {
    day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit', timeZone: 'UTC',
});

export function formatDate(value) {
    if (!value) return '—';

    const normalized = value.replace(' ', 'T').replace(/([+-]\d{2})$/, '$1:00');
    return dateTime.format(new Date(normalized));
}

export function duration(seconds) {
    const parts = [];
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    if (hours) parts.push(hours + ' ч');
    if (minutes) parts.push(minutes + ' мин');
    if (seconds % 60) parts.push(seconds % 60 + ' с');

    return parts.join(' ') || '0 мин';
}
