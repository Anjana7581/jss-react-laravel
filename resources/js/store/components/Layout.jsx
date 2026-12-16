import { useEffect, useRef, useState } from 'react';
import { Link, NavLink, useLocation, useNavigate, useSearchParams } from 'react-router-dom';
import { useStore } from '../lib/StoreContext';
import { api } from '../lib/api';
import { Bag, UserIcon, WhatsAppIcon } from './icons';

export const activeCats = (sp) => [...sp.getAll('category[]'), ...sp.getAll('category')];

function Announce({ items }) {
    const [i, setI] = useState(0);
    useEffect(() => {
        if (items.length < 2) return undefined;
        const t = setInterval(() => setI((n) => (n + 1) % items.length), 4000);
        return () => clearInterval(t);
    }, [items.length]);
    return (
        <div className="o-announce" id="announce">
            {items.map((m, k) => (
                <span key={k} className={k === i ? 'is-on' : ''}>{m}</span>
            ))}
        </div>
    );
}

function Logo({ site }) {
    return site.logo ? <img src={site.logo} alt={site.name} /> : <>{site.name}</>;
}

export default function Layout({ children }) {
    const { site, categories, user, cartCount, toastMsg, toastOn, applyBootstrap, toast } = useStore();
    const { pathname } = useLocation();
    const [sp] = useSearchParams();
    const navigate = useNavigate();
    const [drawer, setDrawer] = useState(false);
    const [dd, setDd] = useState(false);
    const ddRef = useRef(null);
    const [q, setQ] = useState(sp.get('q') || '');

    useEffect(() => setQ(sp.get('q') || ''), [sp]);
    useEffect(() => { setDrawer(false); setDd(false); }, [pathname]);
    useEffect(() => { document.body.style.overflow = drawer ? 'hidden' : ''; }, [drawer]);
    useEffect(() => {
        const onKey = (e) => { if (e.key === 'Escape') { setDrawer(false); setDd(false); } };
        const onClick = (e) => { if (ddRef.current && !ddRef.current.contains(e.target)) setDd(false); };
        document.addEventListener('keydown', onKey);
        document.addEventListener('click', onClick);
        return () => { document.removeEventListener('keydown', onKey); document.removeEventListener('click', onClick); };
    }, []);

    const cats = activeCats(sp);
    const navMain = categories.slice(0, 4);
    const navMore = categories.slice(4);
    const trackUrl = user ? '/account/orders' : '/signin';
    const isCustomer = user && !user.is_admin;
    const social = site.social || {};
    const hasSocial = Object.values(social).some(Boolean);
    const policies = [
        ['Privacy Policy', '/page/privacy'],
        ['Terms & Conditions', '/page/terms'],
        ['Refund Policy', '/page/returns'],
        ['Shipping Policy', '/page/shipping'],
    ];

    const logout = async () => {
        const wasAdmin = user?.is_admin;
        try {
            applyBootstrap(await api.post('logout'));
        } catch (e) {
            toast(e.message);
            return;
        }
        if (wasAdmin) window.location.href = '/admin/login';
        else { navigate('/'); toast('Signed out.'); }
    };

    const submitSearch = (e) => {
        e.preventDefault();
        navigate(q.trim() ? `/shop?q=${encodeURIComponent(q.trim())}` : '/shop');
    };

    const onHome = pathname === '/';
    const isShop = pathname === '/shop' || pathname.startsWith('/product/');
    const tabOn = (cond) => (cond ? 'is-on' : '');

    return (
        <>
            <a className="skip-link" href="#main">Skip to content</a>
            <Announce items={site.announce || []} />

            <header className="o-header">
                <div className="o-wrap o-header__row">
                    <button className="o-icon o-burger nav-toggle" aria-label="Open menu" aria-expanded={drawer} onClick={() => setDrawer(true)}>
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round"><path d="M3 6h18M3 12h18M3 18h18" /></svg>
                    </button>

                    <Link to="/" className="o-logo" aria-label={site.name}><Logo site={site} /></Link>

                    <form className="o-search" role="search" onSubmit={submitSearch}>
                        <button type="submit" aria-label="Search"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round"><circle cx="11" cy="11" r="7" /><path d="M21 21l-4.3-4.3" /></svg></button>
                        <input type="text" name="q" value={q} onChange={(e) => setQ(e.target.value)} placeholder="Search products..." aria-label="Search the store" />
                    </form>

                    <div className="o-actions">
                        <Link to={trackUrl} className="o-track">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0z" /><circle cx="12" cy="10" r="3" /></svg>
                            <span>Track Order</span>
                        </Link>

                        {user ? (
                            user.is_admin ? (
                                <>
                                    <a href="/dashboard" className="o-track" title="Open admin panel"><span style={{ display: 'inline' }}>Admin</span></a>
                                    <button type="button" className="o-track" onClick={logout}><span style={{ display: 'inline' }}>Sign out</span></button>
                                </>
                            ) : (
                                <div className={`account-dropdown ${dd ? 'open' : ''}`} id="accountDropdown" ref={ddRef}>
                                    <button type="button" className="account-dropdown__toggle" aria-haspopup="true" aria-expanded={dd} onClick={(e) => { e.stopPropagation(); setDd(!dd); }}>
                                        <span className="account-dropdown__avatar">{user.name.slice(0, 1).toUpperCase()}</span>
                                        <span>{user.name.length > 12 ? user.name.slice(0, 11) + '…' : user.name}</span>
                                    </button>
                                    <div className="account-dropdown__menu" role="menu">
                                        <Link to="/account">My Account</Link>
                                        <Link to="/account/orders">My Orders</Link>
                                        <Link to="/account/addresses">Addresses</Link>
                                        <Link to="/wishlist">♥ Wishlist</Link>
                                        <div className="account-dropdown__divider" />
                                        <button type="button" className="account-dropdown__logout" onClick={logout}>Sign out</button>
                                    </div>
                                </div>
                            )
                        ) : (
                            <Link to="/signin" className="o-icon" aria-label="Sign in" title="Sign in"><UserIcon /></Link>
                        )}

                        <Link to="/cart" className="o-icon" aria-label="Cart">
                            <Bag />
                            {cartCount > 0 && <span className="o-count">{cartCount}</span>}
                        </Link>
                    </div>
                </div>
            </header>

            <nav className="o-nav" aria-label="Primary">
                <div className="o-wrap o-nav__in">
                    <Link to="/" aria-current={onHome ? 'page' : undefined}>Home</Link>
                    {navMain.map((c) => (
                        <Link key={c.id} to={`/shop?category=${encodeURIComponent(c.slug)}`} aria-current={cats.includes(c.slug) ? 'page' : undefined}>{c.name}</Link>
                    ))}
                    <div className="o-more">
                        <button type="button" aria-haspopup="true">More
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round"><path d="m6 9 6 6 6-6" /></svg>
                        </button>
                        <div className="o-more__menu">
                            {navMore.map((c) => (<Link key={c.id} to={`/shop?category=${encodeURIComponent(c.slug)}`}>{c.name}</Link>))}
                            <Link to="/shop">All Products</Link>
                            <Link to="/shop?on_sale=1">Offers</Link>
                            <Link to="/shop?sort=newest">New Arrivals</Link>
                            {isCustomer && <Link to="/wishlist">♥ Wishlist</Link>}
                            <Link to="/contact">Contact</Link>
                        </div>
                    </div>
                </div>
            </nav>

            {/* Mobile drawer — the scrim MUST stay the very next element (CSS uses .o-drawer.is-open + .o-scrim) */}
            <div className={`o-drawer ${drawer ? 'is-open' : ''}`} id="drawer" aria-hidden={!drawer} role="dialog" aria-label="Menu">
                <div className="o-drawer__head">
                    <button type="button" className="drawer-close o-drawer__close" aria-label="Close menu" onClick={() => setDrawer(false)}>
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round"><path d="M5 5l14 14M19 5L5 19" /></svg>
                    </button>
                </div>

                <nav className="o-drawer__nav">
                    <Link to="/" className={onHome ? 'is-on' : ''}>Home</Link>
                    {categories.map((c) => (
                        <Link key={c.id} to={`/shop?category=${encodeURIComponent(c.slug)}`} className={cats.length === 1 && cats[0] === c.slug ? 'is-on' : ''}>{c.name}</Link>
                    ))}
                    <Link to="/shop?on_sale=1">Offers</Link>
                    <Link to="/contact" className={pathname === '/contact' ? 'is-on' : ''}>Contact</Link>
                </nav>

                <div className="o-drawer__acc">
                    {!user ? (
                        <>
                            <Link to="/signin">Sign in</Link>
                            <Link to="/signup">Create account</Link>
                        </>
                    ) : (
                        <>
                            {user.is_admin ? (
                                <a href="/dashboard">Admin dashboard</a>
                            ) : (
                                <>
                                    <Link to="/account">My Account</Link>
                                    <Link to="/account/orders">My Orders</Link>
                                    <Link to="/wishlist">My Wishlist</Link>
                                </>
                            )}
                            <button type="button" onClick={logout}>Sign out</button>
                        </>
                    )}
                </div>

                <div className="o-drawer__foot">
                    <Link to={trackUrl} className="o-drawer__track">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8"><path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z" /><circle cx="12" cy="9.5" r="2.5" /></svg>
                        Track Order
                    </Link>
                </div>
            </div>
            <div className="o-scrim" id="drawerScrim" onClick={() => setDrawer(false)} />

            <main id="main">{children}</main>


            <section className="o-trust">
                <div className="o-wrap o-trust__in">
                    <div className="o-trust__item">
                        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.4">
                            <rect x="2" y="6" width="20" height="12" rx="2" />
                            <circle cx="12" cy="12" r="2.5" />
                        </svg>
                        <b>Cash On Delivery</b>
                        <span>
                            Available with ₹{Number(site.cod_fee || 0).toFixed(0)} confirmation fee.
                        </span>
                    </div>

                    <div className="o-trust__item">
                        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.4">
                            <path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z" />
                            <circle cx="7" cy="18" r="1.6" />
                            <circle cx="17" cy="18" r="1.6" />
                        </svg>
                        <b>Shipping</b>
                        <span>
                            {Number(site.shipping_fee || 0) === 0
                                ? 'Free shipping on all orders.'
                                : Number(site.free_shipping_min || 0) > 0
                                    ? `Free shipping on orders above ₹${Number(site.free_shipping_min).toFixed(0)}.`
                                    : `Shipping fee ₹${Number(site.shipping_fee).toFixed(0)}.`}
                        </span>
                    </div>

                    <div className="o-trust__item">
                        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.4">
                            <path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z" />
                            <path d="m9 12 2 2 4-4" />
                        </svg>
                        <b>Secure Payment</b>
                        <span>Your payment information is processed securely.</span>
                    </div>

                    <div className="o-trust__accept">
                        <b>We accept:</b>
                        <div className="o-chips" style={{ justifyContent: 'flex-start', margin: 0 }}>
                            <span className="o-chip">Cash on delivery</span>
                            <span className="o-chip"><i>UPI</i></span>
                        </div>
                    </div>
                </div>
            </section>


            <footer className="o-footer">
                <div className="o-wrap">
                    <div className="o-footer__grid">
                        <Link to="/" className="o-logo"><Logo site={site} /></Link>
                        <div>
                            <h4>Categories</h4>
                            <ul>
                                {categories.length ? categories.slice(0, 6).map((c) => (
                                    <li key={c.id}><Link to={`/shop?category=${encodeURIComponent(c.slug)}`}>{c.name}</Link></li>
                                )) : <li><Link to="/shop">All products</Link></li>}
                            </ul>
                        </div>
                        <div>
                            <h4>Support</h4>
                            <ul>
                                {policies.map(([label, url]) => (<li key={label}><Link to={url}>{label}</Link></li>))}
                                <li><Link to="/contact">Contact us</Link></li>
                            </ul>
                        </div>
                        <div>
                            {hasSocial && (
                                <>
                                    <h4>Follow us:</h4>
                                    <div className="o-social">
                                        {social.facebook && <a href={social.facebook} style={{ background: '#1877f2' }} aria-label="Facebook" target="_blank" rel="noopener noreferrer"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M14 8V6.5c0-.8.2-1.2 1.3-1.2H17V2.1C16.6 2 15.6 2 14.6 2 12.2 2 10.5 3.5 10.5 6.2V8H8v3.4h2.5V22H14V11.4h2.7L17 8z" /></svg></a>}
                                        {social.instagram && <a href={social.instagram} style={{ background: 'linear-gradient(45deg,#f9ce34,#ee2a7b,#6228d7)' }} aria-label="Instagram" target="_blank" rel="noopener noreferrer"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><rect x="3" y="3" width="18" height="18" rx="5" /><circle cx="12" cy="12" r="4" /><circle cx="17.5" cy="6.5" r="1" fill="currentColor" /></svg></a>}
                                        {social.youtube && <a href={social.youtube} style={{ background: '#ff0000' }} aria-label="YouTube" target="_blank" rel="noopener noreferrer"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path fillRule="evenodd" d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2C2 8.8 2 12 2 12s0 3.2.4 4.8a2.5 2.5 0 0 0 1.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8c.4-1.6.4-4.8.4-4.8s0-3.2-.4-4.8zM10 15V9l5.2 3z" /></svg></a>}
                                        {social.x && <a href={social.x} style={{ background: '#000000' }} aria-label="X (Twitter)" target="_blank" rel="noopener noreferrer"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M17.8 3h3.1l-6.8 7.7L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.3-8.3L2 3h6.4l4.4 5.9zm-1.1 16.2h1.7L7.4 4.7H5.6z" /></svg></a>}
                                        {social.whatsapp && <a href={social.whatsapp} style={{ background: '#25d366' }} aria-label="WhatsApp" target="_blank" rel="noopener noreferrer"><WhatsAppIcon /></a>}
                                    </div>
                                </>
                            )}
                        </div>
                    </div>
                    <div className="o-footer__bottom">{site.copyright}</div>
                </div>
            </footer>

            <nav className="o-tabbar" aria-label="Quick navigation">
                <Link to="/" className={tabOn(onHome)}>
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinejoin="round"><path d="M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" /></svg>
                    Home
                </Link>
                <Link to="/shop" className={tabOn(isShop)}>
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinejoin="round"><rect x="3" y="3" width="7" height="7" rx="1" /><rect x="14" y="3" width="7" height="7" rx="1" /><rect x="3" y="14" width="7" height="7" rx="1" /><rect x="14" y="14" width="7" height="7" rx="1" /></svg>
                    Shop
                </Link>
                <Link to="/wishlist" className={tabOn(pathname === '/wishlist')}>
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z" /></svg>
                    Wishlist
                </Link>
                <Link to="/cart" className={tabOn(pathname === '/cart')}>
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinejoin="round"><path d="M6 7h12l1 13H5L6 7z" /><path d="M9 7a3 3 0 0 1 6 0" /></svg>
                    Cart
                    {cartCount > 0 && <span className="o-count">{cartCount}</span>}
                </Link>
                <Link to={user ? '/account' : '/signin'} className={tabOn(pathname.startsWith('/account') || pathname === '/signin' || pathname === '/signup')}>
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round"><circle cx="12" cy="8" r="4" /><path d="M4 21a8 8 0 0 1 16 0" /></svg>
                    {user ? 'Account' : 'Sign in'}
                </Link>
            </nav>

            {site.whatsapp && (
                <a href={site.wa_link} target="_blank" rel="noopener noreferrer" className="o-wa" aria-label="Chat on WhatsApp">
                    <WhatsAppIcon size={30} />
                </a>
            )}
            <div className={`o-toast ${toastOn ? 'show' : ''}`} id="oToast" role="status">{toastMsg}</div>
        </>
    );
}
