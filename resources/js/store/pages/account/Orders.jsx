import { Link, useSearchParams } from 'react-router-dom';
import { api } from '../../lib/api';
import { useApi, usePageMeta } from '../../lib/hooks';
import { useStore } from '../../lib/StoreContext';
import { rupees } from '../../lib/format';
import AccountLayout from './AccountLayout';

export default function Orders() {
    const { site } = useStore();
    usePageMeta(`My Orders · ${site.name}`);
    const [sp, setSp] = useSearchParams();
    const page = parseInt(sp.get('page') || '1', 10) || 1;
    const { data, loading } = useApi((signal) => api.get('account/orders', { page }, signal), [page]);
    const orders = data?.orders || [];
    const meta = data?.meta;
    const go = (n) => { setSp(n > 1 ? { page: n } : {}); window.scrollTo(0, 0); };

    return (
        <AccountLayout title="My Orders" subtitle="Track and review everything you have ordered.">
            {loading && !data ? <div style={{ minHeight: 300 }} /> : (
                <>
                    <div className="acct-card">
                        {orders.length === 0 ? (
                            <div className="empty"><p>You haven't placed any orders yet.</p><Link to="/shop" className="a-btn">Start Shopping</Link></div>
                        ) : orders.map((o) => (
                            <div className="order-row" key={o.id}>
                                <div>
                                    <strong>{o.order_number}</strong>
                                    <span className="muted">{o.created_at}</span>
                                    {o.items.slice(0, 3).map((item, i) => (
                                        <span key={i} style={{ display: 'flex', gap: 8, alignItems: 'center', marginTop: 6, fontSize: 13 }}>
                                            {item.image && (
                                                item.product_slug ? (
                                                    <Link
                                                        to={`/product/${encodeURIComponent(item.product_slug)}`}
                                                        style={{ display: 'block', flex: 'none' }}
                                                        title={`View ${item.name}`}
                                                    >
                                                        <img
                                                            src={item.image}
                                                            alt={item.name}
                                                            style={{
                                                                width: 32,
                                                                height: 32,
                                                                objectFit: 'cover',
                                                                borderRadius: 6,
                                                                border: '1px solid #eee',
                                                                cursor: 'pointer'
                                                            }}
                                                        />
                                                    </Link>
                                                ) : (
                                                    <img
                                                        src={item.image}
                                                        alt={item.name}
                                                        style={{
                                                            width: 32,
                                                            height: 32,
                                                            objectFit: 'cover',
                                                            borderRadius: 6,
                                                            border: '1px solid #eee',
                                                            flex: 'none'
                                                        }}
                                                    />
                                                )
                                            )}
                                            <span>{item.qty} × {item.name} {item.variant_label && <strong>({item.variant_label})</strong>}</span>
                                        </span>
                                    ))}
                                    {o.items.length > 3 && <span className="muted" style={{ display: 'block', marginTop: 4 }}>+ {o.items.length - 3} more item(s)</span>}
                                </div>

                                <div>
                                    <strong>{rupees(o.total)}</strong>
                                    {o.is_cod && (
                                        <>
                                            {o.cod_fee > 0 && <span className="muted" style={{ display: 'block', fontSize: 12 }}>Confirmation fee: {rupees(o.cod_fee)} ({o.cod_fee_paid ? 'Paid' : 'Pending'})</span>}
                                            <span className="muted" style={{ display: 'block', fontSize: 12 }}>Due on delivery: {rupees(o.cod_balance)}</span>
                                        </>
                                    )}
                                    <span className="muted" style={{ display: 'block', fontSize: 12 }}>
                                        Payment: <span className={`badge badge-${o.payment_status.toLowerCase()}`}>{o.payment_label}</span>
                                    </span>
                                </div>

                                <div><span className={`badge badge-${o.status.toLowerCase()}`}>{o.status_label}</span></div>
                                <Link to={`/account/orders/${o.order_number}`} className="a-btn a-btn--ghost a-btn--sm">View Order</Link>
                            </div>
                        ))}
                    </div>

                    {meta && meta.last_page > 1 && (
                        <div className="pager">
                            {meta.current_page === 1 ? <span className="a-btn a-btn--ghost a-btn--sm" style={{ opacity: 0.5 }}>← Previous</span> : <button type="button" className="a-btn a-btn--ghost a-btn--sm" onClick={() => go(page - 1)}>← Previous</button>}
                            <span className="muted">Page {meta.current_page} of {meta.last_page}</span>
                            {meta.current_page < meta.last_page ? <button type="button" className="a-btn a-btn--ghost a-btn--sm" onClick={() => go(page + 1)}>Next →</button> : <span className="a-btn a-btn--ghost a-btn--sm" style={{ opacity: 0.5 }}>Next →</span>}
                        </div>
                    )}
                </>
            )}
        </AccountLayout>
    );
}
