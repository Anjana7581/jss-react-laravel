import { Link, useParams } from 'react-router-dom';
import { api } from '../../lib/api';
import { useApi, usePageMeta } from '../../lib/hooks';
import { useStore } from '../../lib/StoreContext';
import { rupees } from '../../lib/format';
import AccountLayout from './AccountLayout';
import NotFound from '../NotFound';

export default function OrderDetails() {
    const { number } = useParams();
    const { site } = useStore();
    usePageMeta(`My Account · ${site.name}`);
    const { data, loading, error } = useApi((signal) => api.get(`account/orders/${encodeURIComponent(number)}`, null, signal), [number]);

    if (error?.status === 404) return <NotFound />;
    const o = data?.order;

    return (
        <AccountLayout title={`Order ${number}`} subtitle={o ? `Placed on ${o.created_at}` : ''}>
            {loading || !o ? <div style={{ minHeight: 300 }} /> : (
                <>
                    <p style={{ margin: '-8px 0 18px' }}><Link to="/account/orders" className="a-link">← Back to orders</Link></p>

                    <div className="acct-two">
                        <div className="acct-card">
                            <h2>Order Information</h2>
                            <div className="info-list">
                                <p><span>Order Number</span><strong>{o.order_number}</strong></p>
                                <p><span>Date</span><span>{o.created_at}</span></p>
                                <p><span>Status</span><span className={`badge badge-${o.status.toLowerCase()}`}>{o.status_label}</span></p>
                                <p><span>Payment Method</span><span>{o.is_cod ? 'Cash on Delivery' : 'Online Payment'}</span></p>
                                <p><span>Payment Status</span><span className={`badge badge-${o.payment_status.toLowerCase()}`}>{o.payment_label}</span></p>
                                {o.is_cod && o.cod_fee > 0 && (
                                    <>
                                        <p><span>COD confirmation fee (non-refundable)</span><strong>{rupees(o.cod_fee)}</strong></p>
                                        <p><span>Confirmation fee status</span><strong>{o.cod_fee_paid ? 'Paid' : 'Pending'}</strong></p>
                                    </>
                                )}
                                {o.is_cod && <p><span>Balance payable on delivery</span><strong>{rupees(o.cod_balance)}</strong></p>}
                            </div>
                            {o.cod_fee_pending && (
                                <p className="muted" style={{ marginTop: 14, fontSize: 13 }}>Your COD confirmation fee is pending. Please complete the confirmation payment before your order can be processed.</p>
                            )}
                        </div>

                        <div className="acct-card">
                            <h2>Delivery Address</h2>
                            <div className="info-list">
                                <p className="block"><strong>{o.name}</strong></p>
                                <p className="block">{o.phone}</p>
                                <p className="block">{o.email}</p>
                                <p className="block muted">{o.address}, {o.post_name ? `${o.post_name}, ` : ''}{o.city}, {o.state} - {o.pincode}</p>
                                {o.notes && <p className="block"><span className="muted">Notes:</span> {o.notes}</p>}
                            </div>
                        </div>
                    </div>

                    <div className="acct-card">
                        <h2>Ordered Products</h2>
                        {o.items.map((item, i) => {
                            const productSlug = item.product_slug || item.slug || item.product?.slug;
                            const image = item.image && (
                                <img
                                    src={item.image}
                                    alt={item.name || 'Product'}
                                    style={{ maxWidth: '100%', maxHeight: '100%', objectFit: 'contain' }}
                                />
                            );

                            return (
                                <div className="line-item" key={i} style={{ display: 'flex', gap: 12, alignItems: 'flex-start' }}>
                                    {item.image && (
                                        <div style={{ width: 64, height: 64, flexShrink: 0, display: 'flex', alignItems: 'center', justifyContent: 'center', border: '1px solid #eee', borderRadius: 8, background: '#fff', padding: 4 }}>
                                            {productSlug ? (
                                                <Link to={`/product/${encodeURIComponent(productSlug)}`} aria-label={`View ${item.name}`} style={{ width: '100%', height: '100%', display: 'flex', alignItems: 'center', justifyContent: 'center', cursor: 'pointer' }}>
                                                    {image}
                                                </Link>
                                            ) : image}
                                        </div>
                                    )}
                                    <div style={{ flex: 1 }}>
                                        <strong>{item.name}</strong>
                                        {item.variant_label && <span style={{ display: 'inline-block', marginTop: 4, padding: '2px 10px', border: '1px solid #d1d5db', borderRadius: 999, fontSize: 13, fontWeight: 600 }}>Colour: {item.variant_label}</span>}
                                        <span className="muted" style={{ display: 'block' }}>SKU: {item.sku} · Qty: {item.qty} × {rupees(item.price)}</span>
                                    </div>
                                    <strong>{rupees(item.line_total)}</strong>
                                </div>
                            );
                        })}

                        <div className="totals">
                            <div><span>Subtotal</span><span>{rupees(o.subtotal)}</span></div>
                            {o.shipping > 0 && <div><span>Shipping</span><span>{rupees(o.shipping)}</span></div>}
                            {o.discount > 0 && <div><span>Online payment discount</span><span>− {rupees(o.discount)}</span></div>}
                            <div className="grand"><span>Order total</span><span>{rupees(o.total)}</span></div>
                            {o.is_cod ? (
                                <>
                                    {o.cod_fee > 0 && <div><span>COD confirmation fee (non-refundable)</span><span>{rupees(o.cod_fee)} ({o.cod_fee_paid ? 'Paid' : 'Pending'})</span></div>}
                                    <div className="grand"><span>Pay on delivery</span><span>{rupees(o.cod_balance)}</span></div>
                                </>
                            ) : (
                                <div><span>Online payment</span><span>{o.fully_paid ? 'Paid' : o.payment_label}</span></div>
                            )}
                        </div>
                    </div>
                </>
            )}
        </AccountLayout>
    );
}
