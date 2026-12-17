const API_BASE_URL = (import.meta.env.VITE_API_URL || 'http://localhost:8000').replace(/\/$/, '');

export class ApiError extends Error {
    public readonly status: number;
    public readonly errors: Record<string, string[]>;

    public constructor(status: number, message: string, errors: Record<string, string[]> = {}) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.errors = errors;
    }
}

export function extractValidationErrors(error: unknown): Record<string, string> {
    if (!(error instanceof ApiError)) {
        return {};
    }

    const mapped: Record<string, string> = {};
    for (const [field, messages] of Object.entries(error.errors)) {
        if (messages.length > 0) {
            mapped[field] = messages[0];
        }
    }

    return mapped;
}

function getCookie(name: string): string | null {
    const match = document.cookie.match(new RegExp(`(^|; )${name}=([^;]*)`));
    return match ? decodeURIComponent(match[2]) : null;
}

export async function ensureCsrfCookie(): Promise<void> {
    await fetch(`${API_BASE_URL}/sanctum/csrf-cookie`, {
        method: 'GET',
        credentials: 'include',
        headers: {
            Accept: 'application/json',
        },
    });
}

async function request<T>(method: string, path: string, body?: unknown): Promise<T> {
    const isMutating = !['GET', 'HEAD', 'OPTIONS'].includes(method);

    if (isMutating && !getCookie('XSRF-TOKEN')) {
        await ensureCsrfCookie();
    }

    const headers: Record<string, string> = {
        Accept: 'application/json',
    };

    if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
    }

    const xsrfToken = getCookie('XSRF-TOKEN');
    if (xsrfToken) {
        headers['X-XSRF-TOKEN'] = xsrfToken;
    }

    const response = await fetch(`${API_BASE_URL}${path}`, {
        method,
        credentials: 'include',
        headers,
        body: body !== undefined ? JSON.stringify(body) : undefined,
    });

    if (response.status === 204) {
        return undefined as T;
    }

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new ApiError(
            response.status,
            typeof data.message === 'string' ? data.message : `Request failed with status ${response.status}`,
            typeof data.errors === 'object' && data.errors !== null ? data.errors : {},
        );
    }

    return data as T;
}

export const api = {
    get: <T>(path: string): Promise<T> => request<T>('GET', path),
    post: <T>(path: string, body?: unknown): Promise<T> => request<T>('POST', path, body),
    put: <T>(path: string, body?: unknown): Promise<T> => request<T>('PUT', path, body),
    del: <T>(path: string): Promise<T> => request<T>('DELETE', path),
};
