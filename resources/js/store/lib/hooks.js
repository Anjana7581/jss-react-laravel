import { useEffect, useRef, useState } from 'react';
import { useLocation } from 'react-router-dom';
import { useStore } from './StoreContext';

/** <title> + meta description for the current page. */
export function usePageMeta(title, description) {
    const { site } = useStore();
    useEffect(() => {
        if (title) document.title = title;
        if (description !== undefined) {
            let m = document.querySelector('meta[name="description"]');
            if (!m) {
                m = document.createElement('meta');
                m.name = 'description';
                document.head.appendChild(m);
            }
            m.content = description || site.tagline || '';
        }
    }, [title, description, site.tagline]);
}

/** adds a class to <body> while a page is shown (used to scope page-only CSS) */
export function useBodyClass(name) {
    useEffect(() => {
        document.body.classList.add(name);
        return () => document.body.classList.remove(name);
    }, [name]);
}

/**
 * Load JSON from the API whenever `key` changes.
 * returns { data, error, loading, reload, setData }
 */
export function useApi(loader, deps) {
    const [state, setState] = useState({ data: null, error: null, loading: true });
    const [tick, setTick] = useState(0);
    const loaderRef = useRef(loader);
    loaderRef.current = loader;

    useEffect(() => {
        const ctrl = new AbortController();
        setState((s) => ({ ...s, loading: true, error: null }));
        loaderRef
            .current(ctrl.signal)
            .then((data) => setState({ data, error: null, loading: false }))
            .catch((error) => {
                if (error.name === 'AbortError') return;
                setState({ data: null, error, loading: false });
            });
        return () => ctrl.abort();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [...deps, tick]);

    return {
        ...state,
        reload: () => setTick((t) => t + 1),
        setData: (updater) =>
            setState((s) => ({ ...s, data: typeof updater === 'function' ? updater(s.data) : updater })),
    };
}

/** scroll to top + Meta Pixel PageView on every route change */
export function useRouteEffects() {
    const { pathname, search } = useLocation();
    const first = useRef(true);
    useEffect(() => {
        window.scrollTo(0, 0);
        if (first.current) {
            first.current = false;
            return;
        }
        if (typeof window.fbq === 'function') window.fbq('track', 'PageView');
    }, [pathname, search]);
}
