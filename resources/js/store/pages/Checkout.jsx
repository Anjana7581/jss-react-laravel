
import { useEffect, useMemo, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { api } from '../lib/api';
import { useApi, useBodyClass, usePageMeta } from '../lib/hooks';
import { useStore } from '../lib/StoreContext';
import { rupees } from '../lib/format';
import FieldError from '../components/FieldError';

const EMPTY = {
    name: '',
    phone: '',
    email: '',
    address: '',
    post_name: '',
    city: '',
    pincode: '',
    state: 'Kerala',
    notes: ''
};

export default function Checkout() {
    const { site, user, setCartCount, toast } = useStore();
    const navigate = useNavigate();

    useBodyClass('is-checkout');
    usePageMeta(`Checkout — ${site.name}`);

    const { data, loading, error } = useApi(
        (signal) => api.get('checkout', null, signal),
        []
    );

    const [form, setForm] = useState(EMPTY);
    const [savedId, setSavedId] = useState('');
    const [payment, setPayment] = useState('cod');
    const [saveAddress, setSaveAddress] = useState(true);
    const [err, setErr] = useState(null);
    const [busy, setBusy] = useState(false);

    // Redirect if cart is empty
    useEffect(() => {
        if (error?.data?.empty) {
            toast('Your cart is empty.');
            navigate('/cart', { replace: true });
        }
    }, [error, navigate, toast]);

    // Prefill saved address or account details
    useEffect(() => {
        if (!data) return;

        const def = data.saved_addresses.find(
            (a) => a.id === data.default_address_id
        );

        setSavedId(def ? String(def.id) : '');

        setForm({
            ...EMPTY,
            name: def?.name ?? data.user?.name ?? '',
            phone: def?.phone ?? '',
            email: data.user?.email ?? '',
            address: def?.address ?? '',
            post_name: def?.post_name ?? '',
            city: def?.city ?? '',
            pincode: def?.pincode ?? '',
            state: def?.state ?? 'Kerala'
        });
    }, [data]);

    const set = (k) => (e) => {
        setForm({ ...form, [k]: e.target.value });
    };

    const hasSaved = !!(user && data?.saved_addresses.length);

    const chooseSaved = (e) => {
        const id = e.target.value;
        setSavedId(id);

        const a = data.saved_addresses.find(
            (x) => String(x.id) === id
        );

        if (!a) return;

        setForm({
            ...form,
            name: a.name || '',
            phone: a.phone || '',
            address: a.address || '',
            post_name: a.post_name || '',
            city: a.city || '',
            state: a.state || '',
            pincode: a.pincode || ''
        });
    };

    // Calculate order totals
    const totals = useMemo(() => {
        if (!data) return null;

        const online = payment === 'razorpay';

        const onlinePercent = Math.max(
            0,
            Number(data.online_percent || 0)
        );

        const discount = online && onlinePercent > 0
            ? Math.round(data.subtotal * onlinePercent) / 100
            : 0;

        const orderTotal = Math.max(
            0,
            data.subtotal + data.shipping - discount
        );

        const configuredCodFee = Math.max(
            0,
            Number(data.cod_fee || 0)
        );

        const codFee = !online
            ? Math.min(configuredCodFee, orderTotal)
            : 0;

        return {
            online,
            onlinePercent,
            discount,
            orderTotal,
            codFee,
            codBalance: Math.max(0, orderTotal - codFee)
        };
    }, [data, payment]);

    const hasCodFee = !totals?.online && totals?.codFee > 0;

    const hasOnlineDiscount =
        totals?.onlinePercent > 0 && totals?.discount > 0;

    // Free-shipping information comes from the same admin settings used by Laravel.
    const freeShippingMin = Math.max(0, Number(data?.free_shipping_min || 0));
    const flatShippingFee = Math.max(0, Number(data?.shipping_fee || 0));
    const freeShippingUnlocked =
        freeShippingMin > 0 && Number(data?.subtotal || 0) >= freeShippingMin;
    const amountForFreeShipping = Math.max(
        0,
        freeShippingMin - Number(data?.subtotal || 0)
    );

    // Submit checkout
    const submit = async (e) => {
        e.preventDefault();

        setBusy(true);
        setErr(null);

        try {
            const res = await api.post('checkout', {
                ...form,
                payment_method: payment,
                save_address: user && !hasSaved ? saveAddress : false,
                saved_address_id: savedId ? Number(savedId) : null
            });

            if (res.status === 'success') {
                setCartCount(0);
                navigate(`/order/${res.order_number}`);
            } else {
                navigate('/checkout/payment');
            }
        } catch (ex) {
            setErr(ex);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } finally {
            setBusy(false);
        }
    };

    if (loading || !data) {
        return <div style={{ minHeight: '50vh' }} />;
    }

    const generalErrors = err
        ? [
            err.first('cart'),
            err.errors && Object.keys(err.errors).length === 0
                ? err.message
                : null
        ].filter(Boolean)
        : [];

    return (
        <>
            <style>{`
                .checkout-payment-box {
                    padding: 16px;
                    margin-bottom: 24px;
                    border: 1px solid var(--border, #e5e7eb);
                    border-radius: 10px;
                    background: var(--surface, #fff);
                }

                .checkout-payment-box > strong {
                    display: block;
                    margin-bottom: 14px;
                    font-size: 16px;
                }

                .checkout-payment-box .pay-opt {
                    display: flex;
                    align-items: flex-start;
                    gap: 10px;
                    padding: 12px;
                    margin: 8px 0 0;
                    border: 1px solid var(--border, #e5e7eb);
                    border-radius: 8px;
                    cursor: pointer;
                    transition: border-color .2s ease, background .2s ease;
                }

                .checkout-payment-box .pay-opt.is-selected {
                    border-color: var(--primary, #4f46e5);
                    background: rgba(79, 70, 229, .035);
                }

                .checkout-payment-box .pay-opt input {
                    margin-top: 3px;
                    flex: 0 0 auto;
                    accent-color: var(--primary, #4f46e5);
                }

                .checkout-payment-box .pay-opt > span {
                    display: flex;
                    flex-direction: column;
                    gap: 5px;
                    min-width: 0;
                }

                .checkout-payment-box .pay-opt small {
                    color: var(--fg-soft);
                    font-size: 12px;
                    line-height: 1.5;
                }

                @media (max-width: 600px) {
                    .checkout-payment-box {
                        padding: 13px;
                        margin-bottom: 20px;
                    }

                    .checkout-payment-box .pay-opt {
                        padding: 11px;
                    }
                }
            `}</style>

            <section className="page-head">
                <div className="container">
                    <div className="crumbs">
                        <Link to="/">Home</Link>
                        <span className="sep">›</span>
                        <Link to="/cart">Cart</Link>
                        <span className="sep">›</span>
                        <span>Checkout</span>
                    </div>

                    <h1>Checkout</h1>

                    <p>
                        Enter your delivery details and choose your preferred payment method.
                    </p>
                </div>
            </section>

            <section className="section">
                <div className="container">

                    {generalErrors.length > 0 && (
                        <div
                            style={{
                                padding: '12px 16px',
                                borderRadius: 6,
                                fontSize: 14,
                                background: '#fef2f2',
                                color: '#b91c1c',
                                border: '1px solid #fecaca',
                                marginBottom: 16
                            }}
                        >
                            {generalErrors[0]}
                        </div>
                    )}

                    <form onSubmit={submit} className="cart-layout">

                        <div className="contact-form">

                            {/* Payment method - displayed first */}
                            <div className="field checkout-payment-box">
                                <strong>Choose payment method</strong>

                                <label
                                    className={`pay-opt ${payment === 'cod' ? 'is-selected' : ''}`}
                                >
                                    <input
                                        type="radio"
                                        name="payment_method"
                                        value="cod"
                                        checked={payment === 'cod'}
                                        onChange={() => setPayment('cod')}
                                        required
                                    />

                                    <span>
                                        <strong>Cash on Delivery</strong>

                                        {Number(data.cod_fee || 0) > 0 ? (
                                            <small>
                                                Pay a non-refundable {rupees(Number(data.cod_fee))}
                                                {' '}confirmation fee now via Razorpay.
                                                Pay the remaining balance when your order is delivered.
                                            </small>
                                        ) : (
                                            <small>
                                                Pay when your order is delivered.
                                            </small>
                                        )}
                                    </span>
                                </label>

                                <label
                                    className={`pay-opt ${payment === 'razorpay' ? 'is-selected' : ''}`}
                                >
                                    <input
                                        type="radio"
                                        name="payment_method"
                                        value="razorpay"
                                        checked={payment === 'razorpay'}
                                        onChange={() => setPayment('razorpay')}
                                        required
                                    />

                                    <span>
                                        <strong>Pay Online with Razorpay</strong>

                                        {Number(data.online_percent || 0) > 0 && (
                                            <span className="pay-badge">
                                                EXTRA {data.online_percent_label}% OFF
                                            </span>
                                        )}

                                        <small>
                                            UPI, cards, net banking and supported payment options.
                                        </small>
                                    </span>
                                </label>

                                <FieldError
                                    error={err}
                                    field="payment_method"
                                />
                            </div>

                            {/* Delivery details */}
                            <h2
                                style={{
                                    fontSize: 'var(--text-xl)',
                                    marginBottom: 'var(--s5)'
                                }}
                            >
                                Delivery details
                            </h2>

                            {hasSaved && (
                                <div className="field">
                                    <label htmlFor="saved_address_id">
                                        Choose saved address
                                    </label>

                                    <select
                                        id="saved_address_id"
                                        value={savedId}
                                        onChange={chooseSaved}
                                    >
                                        <option value="">
                                            — Use new / edited address below —
                                        </option>

                                        {data.saved_addresses.map((a) => (
                                            <option key={a.id} value={a.id}>
                                                {a.label} — {a.name}, {a.post_name}, {a.city} - {a.pincode}
                                                {a.is_default ? ' (Default)' : ''}
                                            </option>
                                        ))}
                                    </select>

                                    <small style={{ color: 'var(--fg-mute)' }}>
                                        Selecting one fills the form below. You can still edit it — editing here does not change your saved address.
                                    </small>
                                </div>
                            )}

                            <div className="field-row">
                                <div className="field">
                                    <label htmlFor="name">Full name</label>

                                    <input
                                        id="name"
                                        type="text"
                                        value={form.name}
                                        onChange={set('name')}
                                        required
                                    />

                                    <FieldError error={err} field="name" />
                                </div>

                                <div className="field">
                                    <label htmlFor="phone">Phone / WhatsApp</label>

                                    <input
                                        id="phone"
                                        type="tel"
                                        value={form.phone}
                                        onChange={set('phone')}
                                        placeholder="10 digit mobile number"
                                        required
                                    />

                                    <FieldError error={err} field="phone" />
                                </div>
                            </div>

                            <div className="field">
                                <label htmlFor="email">Email (optional)</label>

                                <input
                                    id="email"
                                    type="email"
                                    value={form.email}
                                    onChange={set('email')}
                                />

                                <FieldError error={err} field="email" />
                            </div>

                            <div className="field">
                                <label htmlFor="address">Full address</label>

                                <textarea
                                    id="address"
                                    style={{ minHeight: 90 }}
                                    placeholder="House / building, street, landmark"
                                    value={form.address}
                                    onChange={set('address')}
                                    required
                                />

                                <FieldError error={err} field="address" />
                            </div>

                            <div className="field">
                                <label htmlFor="post_name">
                                    Post Name (Post Office)
                                </label>

                                <input
                                    id="post_name"
                                    type="text"
                                    value={form.post_name}
                                    onChange={set('post_name')}
                                    placeholder="e.g. Thenhippalam"
                                    required
                                />

                                <FieldError error={err} field="post_name" />
                            </div>

                            <div className="field-row">
                                <div className="field">
                                    <label htmlFor="city">City / town</label>

                                    <input
                                        id="city"
                                        type="text"
                                        value={form.city}
                                        onChange={set('city')}
                                        required
                                    />

                                    <FieldError error={err} field="city" />
                                </div>

                                <div className="field">
                                    <label htmlFor="pincode">Pincode</label>

                                    <input
                                        id="pincode"
                                        type="text"
                                        inputMode="numeric"
                                        maxLength={6}
                                        value={form.pincode}
                                        onChange={set('pincode')}
                                        required
                                    />

                                    <FieldError error={err} field="pincode" />
                                </div>
                            </div>

                            <div className="field">
                                <label htmlFor="state">State</label>

                                <input
                                    id="state"
                                    type="text"
                                    value={form.state}
                                    onChange={set('state')}
                                    required
                                />

                                <FieldError error={err} field="state" />
                            </div>

                            {user && !hasSaved && (
                                <label
                                    style={{
                                        display: 'flex',
                                        gap: 8,
                                        alignItems: 'center',
                                        cursor: 'pointer',
                                        fontSize: 14,
                                        marginBottom: 16
                                    }}
                                >
                                    <input
                                        type="checkbox"
                                        checked={saveAddress}
                                        onChange={(e) => setSaveAddress(e.target.checked)}
                                    />

                                    Save this address to my account
                                </label>
                            )}

                            <div className="field">
                                <label htmlFor="notes">
                                    Order notes (optional)
                                </label>

                                <textarea
                                    id="notes"
                                    style={{ minHeight: 70 }}
                                    placeholder="Anything we should know? e.g. preferred colour"
                                    value={form.notes}
                                    onChange={set('notes')}
                                />

                                <FieldError error={err} field="notes" />
                            </div>
                        </div>

                        {/* Order Summary */}
                        <aside className="cart-summary">
                            <h3>Your order</h3>

                            {data.items.map((item) => (
                                <div
                                    className="cart-line"
                                    key={item.key}
                                    style={{
                                        alignItems: 'flex-start',
                                        gap: 12
                                    }}
                                >
                                    <span
                                        style={{
                                            display: 'flex',
                                            gap: 10,
                                            alignItems: 'flex-start',
                                            minWidth: 0
                                        }}
                                    >
                                        <img
                                            src={item.image}
                                            alt=""
                                            style={{
                                                width: 48,
                                                height: 48,
                                                flex: 'none',
                                                objectFit: 'cover',
                                                borderRadius: 8,
                                                border: '1px solid #e5e7eb'
                                            }}
                                        />

                                        <span style={{ minWidth: 0 }}>
                                            {item.name}

                                            {item.color && (
                                                <small
                                                    style={{
                                                        display: 'block',
                                                        color: 'var(--ink)',
                                                        fontWeight: 600
                                                    }}
                                                >
                                                    Colour: {item.color}
                                                </small>
                                            )}

                                            <small
                                                style={{
                                                    display: 'block',
                                                    color: 'var(--fg-mute)'
                                                }}
                                            >
                                                {item.qty} × {rupees(item.unit_price)}
                                            </small>
                                        </span>
                                    </span>

                                    <span
                                        style={{
                                            fontWeight: 600,
                                            color: 'var(--ink)'
                                        }}
                                    >
                                        {rupees(item.line_total)}
                                    </span>
                                </div>
                            ))}

                            <div className="cart-line">
                                <span>Subtotal</span>

                                <span style={{ fontWeight: 600, color: 'var(--ink)' }}>
                                    {rupees(data.subtotal)}
                                </span>
                            </div>

                            {flatShippingFee > 0 && (
                                <div className="cart-line">
                                    <span>Shipping</span>

                                    <span style={{ fontWeight: 600, color: 'var(--ink)' }}>
                                        {Number(data.shipping) > 0 ? rupees(data.shipping) : 'Free'}
                                    </span>
                                </div>
                            )}

                            {freeShippingMin > 0 && flatShippingFee > 0 && (
                                <div
                                    style={{
                                        margin: '10px 0 14px',
                                        padding: '10px 12px',
                                        borderRadius: 8,
                                        background: 'var(--surface-soft, #f8fafc)',
                                        border: '1px solid var(--border, #e5e7eb)',
                                        fontSize: 13,
                                        lineHeight: 1.5
                                    }}
                                >
                                    {freeShippingUnlocked ? (
                                        <span style={{ color: 'var(--emerald, #059669)', fontWeight: 600 }}>
                                            You've unlocked free shipping!
                                        </span>
                                    ) : (
                                        <>
                                            <strong>Add {rupees(amountForFreeShipping)} more</strong> to get free shipping.
                                            <span style={{ display: 'block', color: 'var(--fg-soft)', marginTop: 3 }}>
                                                A flat shipping fee of {rupees(flatShippingFee)} applies below {rupees(freeShippingMin)}.
                                            </span>
                                        </>
                                    )}
                                </div>
                            )}

                            {hasOnlineDiscount && (
                                <div
                                    className="cart-line"
                                    style={{
                                        color: 'var(--emerald)',
                                        fontWeight: 600
                                    }}
                                >
                                    <span>
                                        Online payment discount ({data.online_percent_label}%)
                                    </span>

                                    <span>
                                        − {rupees(totals.discount)}
                                    </span>
                                </div>
                            )}

                            <div className="cart-line is-total">
                                <span>Order total</span>
                                <span>{rupees(totals.orderTotal)}</span>
                            </div>

                            {/* COD breakdown */}
                            {!totals.online && (
                                <div
                                    style={{
                                        fontSize: 13,
                                        color: 'var(--fg-soft)',
                                        lineHeight: 1.7
                                    }}
                                >
                                    {hasCodFee ? (
                                        <>
                                            <div className="cart-line">
                                                <span>Pay now</span>
                                                <strong>{rupees(totals.codFee)}</strong>
                                            </div>

                                            <div className="cart-line">
                                                <span>Balance on delivery</span>
                                                <strong>{rupees(totals.codBalance)}</strong>
                                            </div>

                                            <small>
                                                The confirmation fee is included in the order total, not added on top.
                                            </small>
                                        </>
                                    ) : (
                                        <div className="cart-line">
                                            <span>Pay on delivery</span>
                                            <strong>{rupees(totals.orderTotal)}</strong>
                                        </div>
                                    )}
                                </div>
                            )}

                            <button
                                type="submit"
                                className="btn btn--indigo btn--block"
                                disabled={busy}
                            >
                                {busy
                                    ? 'Please wait…'
                                    : 'Continue to payment / Place order →'}
                            </button>

                            <Link
                                to="/cart"
                                style={{
                                    display: 'block',
                                    textAlign: 'center',
                                    marginTop: 12,
                                    fontSize: 14,
                                    color: 'var(--fg-mute)'
                                }}
                            >
                                ← Back to cart
                            </Link>
                        </aside>
                    </form>
                </div>
            </section>
        </>
    );
}
