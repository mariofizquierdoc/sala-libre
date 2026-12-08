/**
 * Small fetch wrapper for the admin JSON API: same-origin session cookie, Laravel's
 * XSRF-TOKEN cookie sent back as a header, and typed results for 409 and 422.
 */

export type Conflict = {
    date: string;
    start: string;
    end: string;
    conflicts_with: {
        id: number;
        description: string;
        start: string;
        end: string;
    }[];
};

export type ApiResult<T> =
    | { kind: 'ok'; data: T }
    | { kind: 'conflict'; conflicts: Conflict[]; total: number }
    | { kind: 'invalid'; message: string; errors: Record<string, string> }
    | { kind: 'error'; message: string };

function xsrfToken(): string | null {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : null;
}

export async function apiRequest<T>(
    method: 'GET' | 'POST' | 'PATCH' | 'DELETE',
    url: string,
    body?: unknown,
): Promise<ApiResult<T>> {
    const headers: Record<string, string> = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };
    const token = xsrfToken();

    if (token) {
        headers['X-XSRF-TOKEN'] = token;
    }

    if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
    }

    let response: Response;

    try {
        const init: RequestInit = {
            method,
            headers,
            credentials: 'same-origin',
        };

        if (body !== undefined && method !== 'GET') {
            init.body = JSON.stringify(body);
        }

        response = await fetch(url, init);
    } catch {
        return {
            kind: 'error',
            message: 'No se pudo conectar con el servidor.',
        };
    }

    const json = await response.json().catch(() => ({}));

    if (response.ok) {
        return { kind: 'ok', data: json as T };
    }

    if (response.status === 409) {
        return {
            kind: 'conflict',
            conflicts: json.conflicts ?? [],
            total: json.total_occurrences ?? 1,
        };
    }

    if (response.status === 422) {
        const errors: Record<string, string> = {};

        for (const [field, messages] of Object.entries(
            (json.errors ?? {}) as Record<string, string[]>,
        )) {
            errors[field] = messages[0];
        }

        return {
            kind: 'invalid',
            message: json.message ?? 'Revisa los datos.',
            errors,
        };
    }

    if (response.status === 419 || response.status === 401) {
        return {
            kind: 'error',
            message: 'Tu sesión expiró. Recarga la página e inicia sesión.',
        };
    }

    return {
        kind: 'error',
        message: json.message || `Error del servidor (${response.status}).`,
    };
}
