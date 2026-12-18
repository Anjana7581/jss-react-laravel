
import {
    createContext,
    useCallback,
    useContext,
    useEffect,
    useMemo,
    useRef,
    useState,
} from 'react';

import { api } from './api';

const Ctx = createContext(null);

export const useStore = () => useContext(Ctx);

export function StoreProvider({ children }) {
    const initial = window.__STORE__ || {};

    const [site, setSite] = useState(initial.site || {});
    const [categories, setCategories] = useState(initial.categories || []);
    const [user, setUser] = useState(initial.user || null);
    const [cartCount, setCartCount] = useState(initial.cart_count || 0);

    const [wishlistIds, setWishlistIds] = useState(
        initial.wishlist_ids || []
    );

    const [wishlistItems, setWishlistItems] = useState(
        initial.wishlist_items || []
    );

    const [toastMsg, setToastMsg] = useState('');
    const [toastOn, setToastOn] = useState(false);

    const timer = useRef(null);

    const toast = useCallback((msg) => {
        if (!msg) return;

        setToastMsg(msg);
        setToastOn(true);

        clearTimeout(timer.current);

        timer.current = setTimeout(() => {
            setToastOn(false);
        }, 2600);
    }, []);

    const updateWishlistState = useCallback((response) => {
        if (Array.isArray(response?.wishlist_ids)) {
            setWishlistIds(response.wishlist_ids);
        }

        if (Array.isArray(response?.wishlist_items)) {
            setWishlistItems(response.wishlist_items);
        }
    }, []);

    const applyBootstrap = useCallback((b) => {
        if (!b) return;

        if (b.site) setSite(b.site);
        if (b.categories) setCategories(b.categories);

        if (Object.prototype.hasOwnProperty.call(b, 'user')) {
            setUser(b.user || null);

            if (!b.user) {
                setWishlistIds([]);
                setWishlistItems([]);
            }
        }

        if (b.cart_count !== undefined) {
            setCartCount(b.cart_count || 0);
        }

        if (Array.isArray(b.wishlist_ids)) {
            setWishlistIds(b.wishlist_ids);
        }

        if (Array.isArray(b.wishlist_items)) {
            setWishlistItems(b.wishlist_items);
        }
    }, []);

    const refresh = useCallback(async () => {
        try {
            const response = await api.get('bootstrap');

            applyBootstrap(response);

            if (response?.user) {
                try {
                    const wishlistResponse = await api.get('wishlist');
                    updateWishlistState(wishlistResponse);
                } catch (error) {
                    console.error('Wishlist refresh failed:', error);
                }
            }
        } catch (error) {
            console.error('Store refresh failed:', error);
        }
    }, [applyBootstrap, updateWishlistState]);

    const isWishlisted = useCallback(
        (productId, variantId = null) => {
            return wishlistItems.some((item) =>
                Number(item.product_id ?? item.productId) === Number(productId) &&
                Number(item.variant_id ?? item.variantId ?? 0) === Number(variantId ?? 0)
            );
        },
        [wishlistItems]
    );

    const toggleWishlist = useCallback(
        async (productId, variantId = null) => {
            const response = await api.post(`wishlist/${productId}`, {
                variant_id: variantId,
            });

            updateWishlistState(response);
            toast(response.message);

            return response;
        },
        [toast, updateWishlistState]
    );

    const removeWishlistItem = useCallback(
        async (productId, variantId = null) => {
            const response = await api.delete(
                `wishlist/${productId}`,
                { variant_id: variantId }
            );

            updateWishlistState(response);
            toast(response.message);

            return response;
        },
        [toast, updateWishlistState]
    );

    useEffect(() => {
        refresh();

        return () => clearTimeout(timer.current);
    }, [refresh]);

    const value = useMemo(() => ({
        site,
        categories,
        user,
        cartCount,
        wishlistIds,
        wishlistItems,
        setUser,
        setCartCount,
        setWishlistIds,
        setWishlistItems,
        setSite,
        toast,
        toastMsg,
        toastOn,
        applyBootstrap,
        refresh,
        toggleWishlist,
        removeWishlistItem,
        isWishlisted,
    }), [
        site,
        categories,
        user,
        cartCount,
        wishlistIds,
        wishlistItems,
        toast,
        toastMsg,
        toastOn,
        applyBootstrap,
        refresh,
        toggleWishlist,
        removeWishlistItem,
        isWishlisted,
    ]);

    return (
        <Ctx.Provider value={value}>
            {children}
        </Ctx.Provider>
    );
}
