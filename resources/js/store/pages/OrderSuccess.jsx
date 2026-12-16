import { Link, useParams } from 'react-router-dom';
import { api } from '../lib/api';
import { useApi, usePageMeta } from '../lib/hooks';
import { useStore } from '../lib/StoreContext';
import { rupees } from '../lib/format';
import NotFound from './NotFound';

export default function OrderSuccess() {
    const { number } = useParams();
    const { site, setCartCount } = useStore();
    usePageMeta(`Order placed — ${site.name}`);
    const { data, loading, error } = useApi(async (signal) => {
        const res = await api.get(`orders/${encodeURIComponent(number)}/success`, null, signal);
        setCartCount(0);
        return res;
    }, [number]);

    if (error) return <NotFound />;
    if (loading || !data) return <div style={{ minHeight: '50vh' }} />;
    const { order } = data;

    return (
        <section className="section">
            <div className="container" style={{ maxWidth: 720 }}>
                <div style={{ textAlign: 'center', marginBottom: 'var(--s7)' }}>
                    <div style={{ width: 64, height: 64, margin: '0 auto var(--s4)', borderRadius: 999, background: '#ECFDF5', color: '#047857', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: 30 }}>✓</div>
                    <h1 style={{ fontSize: 'var(--text-3xl)', marginBottom: 'var(--s2)' }}>Thank you, {order.name}!</h1>
                    <p style={{ color: 'var(--fg-soft)' }}>
                        Your order <strong>{order.order_number}</strong> has been placed.{' '}
                        {order.payment_method === 'razorpay'
                            ? 'Your online payment is confirmed.'
                            : `Your ₹${Number(order.cod_fee).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} COD confirmation fee has been received. We will contact you on ${order.phone} if needed.`}
                        {order.email && <> A confirmation email is on its way to <strong>{order.email}</strong>.</>}
                    </p>
                </div>

                <div className="contact-form">
                    <h2 style={{ fontSize: 'var(--text-xl)', marginBottom: 'var(--s4)' }}>Order details</h2>

                    {order.items.map((item, i) => (
                        <div className="cart-line" key={i} style={{ alignItems: 'flex-start', gap: 12 }}>
                            <span style={{ display: 'flex', gap: 10, alignItems: 'flex-start', minWidth: 0 }}>
                                {item.image && <img src={item.image} alt="" style={{ width: 48, height: 48, flex: 'none', objectFit: 'cover', borderRadius: 8, border: '1px solid #e5e7eb' }} />}
                                <span style={{ minWidth: 0 }}>
                                    {item.name}
                                    {item.variant_label && <small style={{ display: 'block', color: 'var(--ink)', fontWeight: 600 }}>Colour: {item.variant_label}</small>}
                                    <small style={{ display: 'block', color: 'var(--fg-mute)' }}>{item.qty} × {rupees(item.price)}</small>
                                </span>
                            </span>
                            <span style={{ fontWeight: 600, color: 'var(--ink)' }}>{rupees(item.line_total)}</span>
                        </div>
                    ))}

                    <div className="cart-line"><span>Subtotal</span><span>{rupees(order.subtotal)}</span></div>
                    {order.shipping > 0 && <div className="cart-line"><span>Shipping</span><span>{rupees(order.shipping)}</span></div>}
                    {order.discount > 0 && <div className="cart-line" style={{ color: 'var(--emerald)', fontWeight: 600 }}><span>Online payment discount</span><span>− {rupees(order.discount)}</span></div>}
                    <div className="cart-line"><span>Payment method</span><span>{order.payment_method === 'razorpay' ? 'Razorpay (Online)' : 'Cash on Delivery'}</span></div>
                    {order.is_cod ? (
                        <>
                            <div className="cart-line"><span>COD confirmation fee (paid, non-refundable)</span><span>{rupees(order.cod_fee)}</span></div>
                            <div className="cart-line"><span>Confirmation fee payment status</span><span>{order.payment_status === 'partially_paid' ? 'Paid via Razorpay' : order.payment_status.charAt(0).toUpperCase() + order.payment_status.slice(1)}</span></div>
                            <div className="cart-line is-total"><span>Remaining amount to pay on delivery</span><span>{rupees(order.cod_balance)}</span></div>
                        </>
                    ) : (
                        <>
                            <div className="cart-line"><span>Payment status</span><span>{order.payment_status === 'paid' ? 'Paid' : order.payment_status.charAt(0).toUpperCase() + order.payment_status.slice(1)}</span></div>
                            <div className="cart-line is-total"><span>Order total (paid)</span><span>{rupees(order.total)}</span></div>
                        </>
                    )}

                    <div style={{ marginTop: 'var(--s5)', fontSize: 14, color: 'var(--fg-soft)', lineHeight: 1.7 }}>
                        <strong style={{ color: 'var(--ink)' }}>Delivery address</strong><br />
                        {order.address}<br />{order.post_name && <>Post: {order.post_name}<br /></>}{order.city}, {order.state} - {order.pincode}
                    </div>
                </div>

                <div style={{ marginTop: 'var(--s5)', display: 'flex', gap: 12, flexWrap: 'wrap', justifyContent: 'center' }}>
                    <a href={`https://wa.me/${data.wa_number}?text=${encodeURIComponent(data.wa_text)}`} target="_blank" rel="noopener noreferrer" className="btn btn--indigo">💬 Send order details on WhatsApp</a>
                    <Link to="/shop" className="btn btn--ghost">Continue shopping</Link>
                </div>
            </div>
        </section>
    );
}
