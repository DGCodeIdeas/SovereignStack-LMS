const DEFAULT_TIMEOUT_MS = 15000;

export class SpaApiError extends Error {
    constructor(status, problem, message) {
        super(message);
        this.name = 'SpaApiError';
        this.status = status;
        this.problem = problem;
    }
}

export function createSpaApiClient({ baseUrl, csrfToken, onUnauthorized = null, timeoutMs = DEFAULT_TIMEOUT_MS }) {
    const base = baseUrl.replace(/\/$/, '');

    async function request(method, path, body = undefined) {
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), timeoutMs);
        const headers = {
            Accept: 'application/json',
            'X-CSRF-Token': csrfToken,
        };
        const init = {
            method,
            credentials: 'same-origin',
            redirect: 'manual',
            headers,
            signal: controller.signal,
        };

        if (body !== undefined) {
            headers['Content-Type'] = 'application/json';
            init.body = JSON.stringify(body);
        }

        let response;
        try {
            response = await fetch(`${base}${path}`, init);
        } catch (error) {
            if (error && error.name === 'AbortError') {
                throw new SpaApiError(0, null, 'The request took too long. Please try again.');
            }
            throw new SpaApiError(0, null, 'The network request failed. Check your connection and try again.');
        } finally {
            window.clearTimeout(timeout);
        }

        if (response.type === 'opaqueredirect' || response.status === 401) {
            if (typeof onUnauthorized === 'function') {
                onUnauthorized();
            }
            throw new SpaApiError(401, null, 'Your session has ended. Sign in again.');
        }

        let problem = null;
        const text = await response.text();
        if (text) {
            try {
                problem = JSON.parse(text);
            } catch {
                problem = null;
            }
        }

        if (!response.ok) {
            const detail = problem && typeof problem.detail === 'string'
                ? problem.detail
                : 'The request could not be completed.';
            throw new SpaApiError(response.status, problem, detail);
        }

        return problem;
    }

    return {
        get(path) {
            return request('GET', path);
        },
        post(path, body = {}) {
            return request('POST', path, body);
        },
    };
}
