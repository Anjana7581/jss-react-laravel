import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { api } from '../../lib/api';
import { useApi, usePageMeta } from '../../lib/hooks';
import { useStore } from '../../lib/StoreContext';
import { rupees } from '../../lib/format';
import AccountLayout from './AccountLayout';

export default function AccountHome() {
    const { site, user, setUser, toast } = useStore();
    usePageMeta(`My Account · ${site.name}`);
    const { data, loading } = useApi((signal) => api.get('account', null, signal), [user?.id]);

    const [p, setP] = useState({ name: '', email: '', phone: '' });
    const [pe, setPe] = useState(null);
    const [pw, setPw] = useState({ current_password: '', password: '', password_confirmation: '' });
    const [pwe, setPwe] = useState(null);

    useEffect(() => { if (data) setP({ name: data.user.name, email: data.user.email, phone: data.user.phone || '' }); }, [data]);

    const saveProfile = async (e) => {
        e.preventDefault(); setPe(null);
        try { const res = await api.patch('account/profile', p); setUser(res.user); toast(res.message); } catch (ex) { setPe(ex); }
    };
    const savePassword = async (e) => {
        e.preventDefault(); setPwe(null);
        try {
            const res = await api.patch('account/password', pw);
            setPw({ current_password: '', password: '', password_confirmation: '' });
            toast(res.message);
        } catch (ex) { setPwe(ex); }
    };

    const first = (user?.name || '').split(' ')[0];

    return (
        <AccountLayout title={`Hello, ${first} 👋`} subtitle="Manage your profile, addresses and orders.">
            {loading || !data ? <div style={{ minHeight: 300 }} /> : (
                <>
                    <div className="acct-stats">
                        <div className="acct-stat"><p>Total Orders</p><h3>{data.total_orders}</h3></div>
                        <div className="acct-stat"><p>Saved Addresses</p><h3>{data.addresses.length}</h3></div>
                        <div className="acct-stat"><p>Member Since</p><h3 className="sm">{data.user.member_since || '—'}</h3></div>
                    </div>

                    <div className="acct-two">
                        <div className="acct-card">
                            <h2>My Profile</h2>
                            <form onSubmit={saveProfile}>
                                <div className="field"><label htmlFor="name">Full Name</label><input id="name" type="text" value={p.name} onChange={(e) => setP({ ...p, name: e.target.value })} required />{pe?.first('name') && <p className="err">{pe.first('name')}</p>}</div>
                                <div className="field"><label htmlFor="email">Email</label><input id="email" type="email" value={p.email} onChange={(e) => setP({ ...p, email: e.target.value })} required />{pe?.first('email') && <p className="err">{pe.first('email')}</p>}</div>
                                <div className="field"><label htmlFor="phone">Phone</label><input id="phone" type="text" value={p.phone} onChange={(e) => setP({ ...p, phone: e.target.value })} />{pe?.first('phone') && <p className="err">{pe.first('phone')}</p>}</div>
                                <button type="submit" className="a-btn">Update Profile</button>
                            </form>
                        </div>

                        <div className="acct-card">
                            <h2>Change Password</h2>
                            <form onSubmit={savePassword}>
                                <div className="field"><label htmlFor="current_password">Current Password</label><input id="current_password" type="password" autoComplete="current-password" value={pw.current_password} onChange={(e) => setPw({ ...pw, current_password: e.target.value })} required />{pwe?.first('current_password') && <p className="err">{pwe.first('current_password')}</p>}</div>
                                <div className="field"><label htmlFor="password">New Password</label><input id="password" type="password" autoComplete="new-password" value={pw.password} onChange={(e) => setPw({ ...pw, password: e.target.value })} required />{pwe?.first('password') && <p className="err">{pwe.first('password')}</p>}</div>
                                <div className="field"><label htmlFor="password_confirmation">Confirm New Password</label><input id="password_confirmation" type="password" autoComplete="new-password" value={pw.password_confirmation} onChange={(e) => setPw({ ...pw, password_confirmation: e.target.value })} required /></div>
                                <button type="submit" className="a-btn">Change Password</button>
                            </form>
                        </div>
                    </div>

                    <div className="acct-card">
                        <div className="acct-card__head"><h2>Recent Orders</h2><Link to="/account/orders" className="a-link">View all orders →</Link></div>
                        {data.orders.length === 0 ? <div className="empty">You haven't placed any orders yet.</div> : data.orders.map((o) => (
                            <div className="order-row" key={o.id}>
                                <div><strong>{o.order_number}</strong><span className="muted">{o.created_at.split(',')[0]}</span></div>
                                <div><strong>{rupees(o.total)}</strong></div>
                                <div><span className={`badge badge-${o.status.toLowerCase()}`}>{o.status}</span></div>
                                <Link to={`/account/orders/${o.order_number}`} className="a-link">View details</Link>
                            </div>
                        ))}
                    </div>

                    <div className="acct-card">
                        <div className="acct-card__head"><h2>Saved Addresses</h2><Link to="/account/addresses" className="a-link">Manage addresses →</Link></div>
                        {data.addresses.length === 0 ? <div className="empty">No saved addresses yet.</div> : data.addresses.map((a) => (
                            <div className="order-row" key={a.id} style={{ gridTemplateColumns: '1fr' }}>
                                <div>
                                    <strong>{a.label} {a.is_default && <span className="badge badge-default">Default</span>}</strong>
                                    <span className="muted" style={{ display: 'block' }}>{a.name} — {a.phone}</span>
                                    <span className="muted" style={{ display: 'block' }}>{a.address}, {a.city}, {a.state} - {a.pincode}</span>
                                </div>
                            </div>
                        ))}
                    </div>
                </>
            )}
        </AccountLayout>
    );
}
