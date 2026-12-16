import { useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { api } from '../lib/api';
import { useApi, usePageMeta } from '../lib/hooks';
import { useStore } from '../lib/StoreContext';
import ProductCard from '../components/ProductCard';

const truthy = (v) => v === '1' || v === 'true' || v === 'on';

export default function Shop() {
    const { site } = useStore();
    const [sp, setSp] = useSearchParams();
    usePageMeta(`Shop — ${site.name}`);

    const q = sp.get('q') || '';
    const cats = [...sp.getAll('category[]'), ...sp.getAll('category')].filter(Boolean);
    const brandsSel = [...sp.getAll('brand[]'), ...sp.getAll('brand')].filter(Boolean);
    const inStock = truthy(sp.get('in_stock'));
    const onSale = truthy(sp.get('on_sale'));
    const sort = sp.get('sort') || 'newest';
    const page = parseInt(sp.get('page') || '1', 10) || 1;

    const [min, setMin] = useState(sp.get('min') || '');
    const [max, setMax] = useState(sp.get('max') || '');
    const [open, setOpen] = useState(false);
    useEffect(() => { setMin(sp.get('min') || ''); setMax(sp.get('max') || ''); }, [sp]);

    const key = sp.toString();
    const { data, loading } = useApi(
        (signal) => api.get('shop', { q, category: cats, brand: brandsSel, min: sp.get('min'), max: sp.get('max'), in_stock: inStock, on_sale: onSale, sort, page }, signal),
        [key]
    );

    // rebuild the URL (always uses category[] / brand[] like the old filter form)
    const go = (patch = {}) => {
        const next = {
            q, category: cats, brand: brandsSel, in_stock: inStock, on_sale: onSale,
            min: sp.get('min') || '', max: sp.get('max') || '', sort, ...patch,
        };
        const out = new URLSearchParams();
        if (next.q) out.set('q', next.q);
        next.category.forEach((c) => out.append('category[]', c));
        next.brand.forEach((b) => out.append('brand[]', b));
        if (next.in_stock) out.set('in_stock', '1');
        if (next.on_sale) out.set('on_sale', '1');
        if (next.min !== '' && next.min != null) out.set('min', next.min);
        if (next.max !== '' && next.max != null) out.set('max', next.max);
        if (next.sort && next.sort !== 'newest') out.set('sort', next.sort);
        if (patch.page && patch.page > 1) out.set('page', patch.page);
        setSp(out);
    };
    const toggle = (list, v) => (list.includes(v) ? list.filter((x) => x !== v) : [...list, v]);

    const categories = data?.categories || [];
    const brands = data?.brands || [];
    const one = cats.length === 1 ? categories.find((c) => c.slug === cats[0]) : null;
    const title = q ? `Results for “${q}”` : one?.name || 'All Products';
    const scope = one ? ` on ${one.name}` : '';
    const meta = data?.meta;
    const products = data?.products || [];

    const pages = [];
    if (meta) for (let p = Math.max(1, meta.current_page - 2); p <= Math.min(meta.last_page, meta.current_page + 2); p++) pages.push(p);

    return (
        <>
            <section className="o-pagehead"><div className="o-wrap"><h1>{title}</h1></div></section>

            <div className="o-wrap">
                <div className="o-shop">
                    <aside className={`o-filter ${open ? 'is-open' : ''}`} id="oFilter" aria-label="Filters">
                        <form id="filter-form" onSubmit={(e) => { e.preventDefault(); go({ min, max }); setOpen(false); }}>
                            <div className="o-filter__head">
                                <span style={{ display: 'inline-flex', gap: 8, alignItems: 'center' }}>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round"><path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0" /><circle cx="16" cy="6" r="2" /><circle cx="10" cy="12" r="2" /><circle cx="18" cy="18" r="2" /></svg> Filter
                                </span>
                                <span style={{ display: 'inline-flex', gap: 14, alignItems: 'center' }}>
                                    <Link to="/shop">Clear Filters</Link>
                                    <button type="button" className="o-filter-toggle" onClick={() => setOpen(false)} style={{ fontSize: 13, textDecoration: 'underline' }}>Close</button>
                                </span>
                            </div>

                            <h4>Availability</h4>
                            <label><input type="checkbox" checked={inStock} onChange={(e) => go({ in_stock: e.target.checked })} /> In Stock</label>
                            <label><input type="checkbox" checked={onSale} onChange={(e) => go({ on_sale: e.target.checked })} /> On Sale</label>

                            {categories.length > 0 && (
                                <>
                                    <h4>Categories</h4>
                                    <div className="o-scroll">
                                        {categories.map((c) => (
                                            <label key={c.id}><input type="checkbox" checked={cats.includes(c.slug)} onChange={() => go({ category: toggle(cats, c.slug) })} /> {c.name} <span className="ct">{c.count}</span></label>
                                        ))}
                                    </div>
                                </>
                            )}

                            {brands.length > 0 && (
                                <>
                                    <h4>Brands</h4>
                                    <div className="o-scroll">
                                        {brands.map((b) => (
                                            <label key={b.id}><input type="checkbox" checked={brandsSel.includes(b.slug)} onChange={() => go({ brand: toggle(brandsSel, b.slug) })} /> {b.name} <span className="ct">{b.count}</span></label>
                                        ))}
                                    </div>
                                </>
                            )}

                            <h4>Price (₹)</h4>
                            <div className="o-price">
                                <input type="number" min="0" value={min} onChange={(e) => setMin(e.target.value)} placeholder="Min" />
                                <input type="number" min="0" value={max} onChange={(e) => setMax(e.target.value)} placeholder="Max" />
                            </div>
                            <button type="submit" className="o-btn o-btn--solid o-btn--block" style={{ marginTop: 12, padding: 10 }}>Apply price</button>
                        </form>
                    </aside>

                    <div>
                        <div className="o-toolbar" style={{ flexWrap: 'wrap' }}>
                            <span>
                                <button type="button" className="o-btn o-filter-toggle" aria-expanded={open} aria-controls="oFilter" onClick={() => setOpen(!open)} style={{ padding: '8px 14px', marginRight: 8, gap: 6 }}>
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round"><path d="M4 6h16M7 12h10M10 18h4" /></svg> Filters
                                </button>
                                Showing {meta?.from ?? 0}–{meta?.to ?? 0} of {meta?.total ?? 0} products{scope}
                            </span>
                            <select value={sort} onChange={(e) => go({ sort: e.target.value })} aria-label="Sort products">
                                <option value="newest">Newest First</option>
                                <option value="price_asc">Price: Low to High</option>
                                <option value="price_desc">Price: High to Low</option>
                                <option value="name">Name: A to Z</option>
                            </select>
                        </div>

                        {loading && !data ? (
                            <div style={{ minHeight: 320 }} />
                        ) : products.length === 0 ? (
                            <p style={{ padding: '56px 0', color: 'var(--o-mute)' }}>No products match your filters. <Link to="/shop" style={{ textDecoration: 'underline' }}>Clear filters</Link></p>
                        ) : (
                            <div className="o-grid" style={{ opacity: loading ? 0.6 : 1, transition: 'opacity .15s' }}>
                                {products.map((p) => <ProductCard key={p.id} product={p} />)}
                            </div>
                        )}

                        {meta && meta.last_page > 1 && (
                            <nav className="o-pager" aria-label="Pagination">
                                {meta.current_page === 1 ? <span style={{ opacity: 0.4 }}>‹</span> : <a href="#prev" onClick={(e) => { e.preventDefault(); go({ page: meta.current_page - 1 }); }}>‹</a>}
                                {pages.map((p) => (
                                    <a key={p} href={`#p${p}`} className={p === meta.current_page ? 'is-active' : ''} onClick={(e) => { e.preventDefault(); go({ page: p }); }}>{p}</a>
                                ))}
                                {meta.current_page < meta.last_page ? <a href="#next" onClick={(e) => { e.preventDefault(); go({ page: meta.current_page + 1 }); }}>›</a> : <span style={{ opacity: 0.4 }}>›</span>}
                            </nav>
                        )}

                        {meta && meta.current_page >= meta.last_page && (
                            <div className="o-end">You've reached the end of the results<small>Showing all products{scope}</small></div>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}
