import { useEffect, useState } from 'react';

/** auto-rotating index (was window.oSlider) */
export function useSlider(count, ms = 5000) {
    const [i, setI] = useState(0);
    const [bump, setBump] = useState(0);

    useEffect(() => {
        if (count < 2) return undefined;
        const t = setInterval(() => setI((n) => (n + 1) % count), ms);
        return () => clearInterval(t);
    }, [count, ms, bump]);

    useEffect(() => {
        if (i >= count) setI(0);
    }, [count, i]);

    return [i, (n) => { setI(n); setBump((b) => b + 1); }];
}
