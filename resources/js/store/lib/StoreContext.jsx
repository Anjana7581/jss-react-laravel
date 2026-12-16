import { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState } from 'react';
import { api } from './api';

const Ctx = createContext(null);
export const useStore = () => useContext(Ctx);

export function StoreProvider({ children }) {
    const initial = window.__STORE__ || {};
    const [site, setSite] = useState(initial.site || {});
    const [categories, setCategories] = useState(initial.categories || []);
    const [user, setUser] = useState(initial.user || null);
    const [cartCount, setCartCount] = useState(initial.cart_count || 0);
    const [wishlistIds, setWishlistIds] = useState(initial.wishlist_ids || []);
    const [toastMsg, setToastMsg] = useState('');
    const [toastOn, setToastOn] = useState(false);
    const timer = useRef(null);

    const toast = useCallback((msg) => {
        if (!msg) return;
        setToastMsg(msg);
        setToastOn(true);
        clearTimeout(timer.current);
        timer.current = setTimeout(() => setToastOn(false), 2600);
    }, []);

    /** apply a /bootstrap style payload (after sign in / sign out) */
    const applyBootstrap = useCallback((b) => {
        if (!b) return;
        if (b.site) setSite(b.site);
        if (b.categories) setCategories(b.categories);
        setUser(b.user || null);
        setCartCount(b.cart_count || 0);
        setWishlistIds(b.wishlist_ids || []);
    }, []);

    const refresh = useCallback(async () => {
        try {
            applyBootstrap(await api.get('bootstrap'));
        } catch (e) {
            /* keep the old data */
        }
    }, [applyBootstrap]);

    const toggleWishlist = useCallback(
        async (productId) => {
            const res = await api.post(`wishlist/${productId}`);
            setWishlistIds(res.wishlist_ids || []);
            toast(res.message);
            return res;
        },
        [toast]
    );

    useEffect(() => () => clearTimeout(timer.current), []);

    const value = useMemo(
        () => ({
            site, categories, user, cartCount, wishlistIds,
            setUser, setCartCount, setWishlistIds, setSite,
            toast, toastMsg, toastOn, applyBootstrap, refresh, toggleWishlist,
        }),
        [site, categories, user, cartCount, wishlistIds, toast, toastMsg, toastOn, applyBootstrap, refresh, toggleWishlist]
    );

    return <Ctx.Provider value={value}>{children}</Ctx.Provider>;
}
