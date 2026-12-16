// Tiny fetch wrapper for the Laravel JSON API (same-origin, session + CSRF cookie).

export class ApiError extends Error {
    constructor(message, status, errors = {}, data = {}) {
        super(message);
        this.status = status;
        this.errors = errors; // { field: ['message'] }
        this.data = data;
    }

    /** first message for a field (or undefined) */
    first(field) {
        const e = this.errors?.[field];
        return Array.isArray(e) ? e[0] : e;
    }

    /** every validation message, flat */
    all() {
        const list = Object.values(this.errors || {}).flat();
        return list.length ? list : [this.message];
    }
}

const xsrf = () => {
    const m = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);
    return m ? decodeURIComponent(m[1]) : '';
};

/** { category: ['a','b'], q: 'x' } -> category[]=a&category[]=b&q=x */
export function toQuery(params = {}) {
    const usp = new URLSearchParams();
    Object.entries(params || {}).forEach(([key, value]) => {
        if (value === undefined || value === null || value === '' || value === false) return;
        if (Array.isArray(value)) value.forEach((v) => usp.append(`${key}[]`, v));
        else usp.append(key, value === true ? '1' : value);
    });
    const s = usp.toString();
    return s ? `?${s}` : '';
}

async function request(method, url, data, signal) {
    const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    const opts = { method, headers, credentials: 'same-origin', signal };

    if (method !== 'GET') {
        headers['X-XSRF-TOKEN'] = xsrf();
        headers['Content-Type'] = 'application/json';
        opts.body = JSON.stringify(data ?? {});
    }

    let res;
    try {
        res = await fetch(url, opts);
    } catch (e) {
        if (e.name === 'AbortError') throw e;
        throw new ApiError('Network error. Please check your connection and try again.', 0);
    }

    let json = {};
    try {
        json = await res.json();
    } catch (e) {
        /* empty body */
    }

    if (!res.ok) {
        // Session expired (419) -> reload once so a fresh CSRF cookie is issued.
        if (res.status === 419) {
            throw new ApiError('Your session expired. Please refresh the page and try again.', 419);
        }
        const msg = json.message || (res.status === 404 ? 'Not found.' : 'Something went wrong. Please try again.');
        throw new ApiError(msg, res.status, json.errors || {}, json);
    }

    return json;
}

const base = '/api/store/';

export const api = {
    get: (path, params, signal) => request('GET', base + path + toQuery(params), null, signal),
    post: (path, data) => request('POST', base + path, data),
    patch: (path, data) => request('PATCH', base + path, data),
    delete: (path, data) => request('DELETE', base + path, data),
};
