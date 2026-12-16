import { useEffect, useRef, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { api } from '../lib/api';
import { useApi, usePageMeta } from '../lib/hooks';
import { useStore } from '../lib/StoreContext';
import { rupees } from '../lib/format';

function loadRazorpay() {
    if (window.Razorpay) return Promise.resolve();
    return new Promise((resolve, reject) => {
        const s = document.createElement('script');
        s.src = 'https://checkout.razorpay.com/v1/checkout.js';
        s.onload = resolve;
        s.onerror = () => reject(new Error('Could not load Razorpay. Check your internet connection.'));
        document.body.appendChild(s);
    });
}

export default function Payment() {
    const { site, setCartCount } = useStore();
    const navigate = useNavigate();
    usePageMeta(`Complete Payment — ${site.name}`);
    const { data, error, loading } = useApi((signal) => api.get('checkout/payment', null, signal), []);
    const [message, setMessage] = useState('Your order is created. Click below to open the secure Razorpay payment window.');
    const [busy, setBusy] = useState(false);
    const btn = useRef(null);

    useEffect(() => { if (error?.data?.none) navigate('/checkout', { replace: true }); }, [error, navigate]);

    if (loading || !data) return <div style={{ minHeight: '50vh' }} />;

    const pay = async () => {
        try { await loadRazorpay(); } catch (e) { setMessage(e.message); return; }

        const options = {
            key: data.key,
            amount: data.amount_paise,
            currency: 'INR',
            name: data.store_name,
            description: data.description,
            order_id: data.razorpay_order_id,
            prefill: data.prefill,
            theme: { color: '#0068E8' },
            handler: async (response) => {
                setBusy(true);
                setMessage('Verifying your payment securely…');
                try {
                    const res = await api.post('checkout/razorpay/verify', response);
                    setCartCount(0);
                    navigate(`/order/${res.order_number}`);
                } catch (e) {
                    setMessage(`${e.message} Please do not pay again until you check with the store.`);
                    setBusy(false);
                }
            },
            modal: { ondismiss: () => setMessage('Payment window closed. You can try again using the button below.') },
        };
        const checkout = new window.Razorpay(options);
        checkout.on('payment.failed', (r) => setMessage(r.error.description || 'Payment failed. Please try again.'));
        checkout.open();
    };

    return (
        <>
            <section className="page-head">
                <div className="container">
                    <div className="crumbs"><Link to="/">Home</Link> <span className="sep">›</span> <Link to="/checkout">Checkout</Link> <span className="sep">›</span> <span>Payment</span></div>
                    <h1>{data.is_cod ? 'Confirm your COD order' : 'Complete your payment'}</h1>
                    <p>Order {data.order_number} · Pay securely using Razorpay.</p>
                </div>
            </section>
            <section className="section">
                <div className="container" style={{ maxWidth: 620 }}>
                    <div className="cart-summary" style={{ padding: 28 }}>
                        <p style={{ margin: '0 0 8px', color: 'var(--fg-soft)' }}>{data.is_cod ? 'Non-refundable COD confirmation fee' : 'Amount payable'}</p>
                        <h2 style={{ fontSize: 34, margin: '0 0 12px' }}>{rupees(data.amount)}</h2>
                        {data.is_cod && (
                            <p style={{ color: 'var(--fg-soft)', margin: '0 0 18px', lineHeight: 1.6 }}>
                                Pay {rupees(data.amount)} now to confirm your Cash on Delivery order. This confirmation fee is non-refundable and is included in the order total. The remaining {rupees(data.cod_balance)} will be collected at delivery.
                            </p>
                        )}
                        <p id="payment-message" role="status" style={{ color: 'var(--fg-soft)', marginBottom: 18 }}>{message}</p>
                        <button type="button" ref={btn} id="pay-now" className="btn btn--indigo btn--block" disabled={busy} onClick={pay}>Pay {rupees(data.amount)} securely</button>
                        <Link to="/checkout" style={{ display: 'block', textAlign: 'center', marginTop: 14, fontSize: 14, color: 'var(--fg-mute)' }}>Return to checkout</Link>
                        <small style={{ display: 'block', marginTop: 20, color: 'var(--fg-mute)', textAlign: 'center' }}>Do not refresh or close this page while payment is being verified.</small>
                    </div>
                </div>
            </section>
        </>
    );
}
