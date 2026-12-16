import { useEffect } from 'react';
import { Link, NavLink, useLocation, useNavigate } from 'react-router-dom';
import { useBodyClass } from '../../lib/hooks';
import { useStore } from '../../lib/StoreContext';
import { api } from '../../lib/api';

/** sidebar + heading shared by every /account page (was layouts/account.blade.php) */
export default function AccountLayout({ title, subtitle, children }) {
    useBodyClass('is-account');
    const { user, applyBootstrap, toast } = useStore();
    const navigate = useNavigate();
    const { pathname } = useLocation();

    useEffect(() => { if (!user) navigate('/signin', { replace: true }); }, [user, navigate]);
    if (!user) return null;

    const logout = async () => {
        try { applyBootstrap(await api.post('logout')); navigate('/'); toast('Signed out.'); } catch (e) { toast(e.message); }
    };
    const cur = (cond) => (cond ? 'page' : undefined);

    return (
        <div className="container">
            <div className="acct-wrap">
                <aside className="acct-side">
                    <div className="acct-user">
                        <div className="acct-avatar">{user.name.slice(0, 1).toUpperCase()}</div>
                        <div>
                            <strong>{user.name}</strong>
                            <span>{user.email}</span>
                        </div>
                    </div>
                    <nav className="acct-nav" aria-label="Account">
                        <Link to="/account" aria-current={cur(pathname === '/account')}>Overview</Link>
                        <Link to="/account/orders" aria-current={cur(pathname.startsWith('/account/orders'))}>My Orders</Link>
                        <Link to="/account/addresses" aria-current={cur(pathname.startsWith('/account/addresses'))}>Addresses</Link>
                        <Link to="/wishlist">♥ Wishlist</Link>
                        <button type="button" className="logout" onClick={logout}>Sign out</button>
                    </nav>
                </aside>

                <section className="acct-main">
                    <div className="acct-head">
                        <h1>{title}</h1>
                        <p>{subtitle}</p>
                    </div>
                    {children}
                </section>
            </div>
        </div>
    );
}
