export const csrf = document.querySelector('meta[name="csrf-token"]').content;

export async function send(url, method, data) {
    const response = await fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf,
        },
        body: data === undefined ? undefined : JSON.stringify(data),
    });

    if (response.status === 401 || response.status === 419) {
        throw new Error('Сессия истекла. Обновите страницу и войдите снова.');
    }

    const result = await response.json().catch(() => null);
    if (!response.ok) {
        throw new Error(response.status === 422 ? result?.message ?? 'Проверьте введённые данные.' : 'Не удалось сохранить изменения.');
    }

    return result;
}
