// Money + small text helpers (same output as the old Blade pages).

/** ₹1,299 or ₹1,299.50 — like Product::rupees() */
export function rupees(amount) {
    const n = Number(amount) || 0;
    const whole = Math.abs(n - Math.round(n)) < 0.005;
    return '₹' + n.toLocaleString('en-IN', {
        minimumFractionDigits: whole ? 0 : 2,
        maximumFractionDigits: whole ? 0 : 2,
    });
}

/** ₹1,299.00 — like number_format($x, 2) */
export function money2(amount) {
    return '₹' + (Number(amount) || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

export const plural = (word, n) => (n === 1 ? word : word + 's');

export const limit = (str, n) => {
    str = String(str ?? '');
    return str.length > n ? str.slice(0, n - 1).trimEnd() + '…' : str;
};

/** Turn a CSS string from the old Blade pages into a React style object. */
export function st(css) {
    const out = {};
    String(css)
        .split(';')
        .forEach((rule) => {
            const i = rule.indexOf(':');
            if (i < 0) return;
            const key = rule.slice(0, i).trim();
            const val = rule.slice(i + 1).trim();
            if (!key) return;
            out[key.startsWith('--') ? key : key.replace(/-([a-z])/g, (_, c) => c.toUpperCase())] = val;
        });
    return out;
}
