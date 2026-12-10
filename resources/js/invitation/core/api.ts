type JsonRecord = Record<string, unknown>;

function csrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

async function request<T>(url: string, init: RequestInit): Promise<T> {
    const response = await fetch(url, {
        credentials: 'same-origin',
        ...init,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken(),
            ...(init.headers ?? {}),
        },
    });

    const payload = (await response.json().catch(() => ({}))) as JsonRecord;

    if (!response.ok) {
        const errors = payload.errors as Record<string, string[]> | undefined;
        const firstError = errors ? Object.values(errors)[0]?.[0] : undefined;
        throw new Error(firstError ?? (payload.message as string) ?? 'Terjadi kesalahan. Silakan coba lagi.');
    }

    return payload as T;
}

export function postJson<T>(url: string, body: JsonRecord): Promise<T> {
    return request<T>(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body),
    });
}

export function getJson<T>(url: string): Promise<T> {
    return request<T>(url, { method: 'GET' });
}
