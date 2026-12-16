import { useEffect } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { api } from '../lib/api';
import { useApi, usePageMeta } from '../lib/hooks';
import { useStore } from '../lib/StoreContext';
import { plural } from '../lib/format';
import ProductCard from '../components/ProductCard';

export default function Wishlist() {
    const { site, user, wishlistIds } = useStore();
    const navigate = useNavigate();
    usePageMeta(`My Wishlist — ${site.name}`);
    useEffect(() => { if (!user) navigate('/signin', { replace: true }); }, [user, navigate]);

    // reload when a heart is toggled so removed items disappear
    const { data, loading } = useApi((signal) => api.get('wishlist', null, signal), [wishlistIds.length, user?.id]);
    const items = data?.products || [];

    return (
        <>
            <section className="o-pagehead"><div className="o-wrap"><h1>My Wishlist</h1></div></section>
            <div className="o-wrap o-wl">
                {loading && !data ? <div style={{ minHeight: 240 }} /> : items.length === 0 ? (
                    <div className="o-empty">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z" /></svg>
                        <h2>Your wishlist is empty</h2>
                        <p>Tap the heart on any product to save it here.</p>
                        <Link to="/shop" className="o-btn o-btn--solid">Explore products</Link>
                    </div>
                ) : (
                    <>
                        <div className="o-toolbar"><span>{items.length} saved {plural('product', items.length)}</span></div>
                        <div className="o-grid">{items.map((p) => <ProductCard key={p.id} product={p} />)}</div>
                    </>
                )}
            </div>
        </>
    );
}
