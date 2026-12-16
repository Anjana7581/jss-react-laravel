
import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { api } from '../lib/api';
import { useApi, useBodyClass, usePageMeta } from '../lib/hooks';
import { useStore } from '../lib/StoreContext';
import { rupees, plural } from '../lib/format';

export default function Cart() {
    const { site, setCartCount, toast } = useStore();

    useBodyClass('is-cart');
    usePageMeta(`Your cart — ${site.name}`);

    const { data, loading, setData } = useApi(
        (signal) => api.get('cart', null, signal),
        []
    );

    const [qtys, setQtys] = useState({});
    const [busy, setBusy] = useState(false);

    useEffect(() => {
        if (data) {
            setQtys(
                Object.fromEntries(
                    data.items.map((i) => [i.key, String(i.qty)])
                )
            );
        }
    }, [data]);

    const apply = (res) => {
        setData(res);
        setCartCount(res.cart_count);
    };

    const update = async () => {
        setBusy(true);

        try {
            const items = Object.entries(qtys).map(([key, qty]) => ({
                key,
                qty: parseInt(qty, 10) || 0,
            }));

            const res = await api.patch('cart', { items });

            apply(res);
            toast(res.message);
        } catch (e) {
            toast(e.message);
        } finally {
            setBusy(false);
        }
    };

    const remove = async (key) => {
        setBusy(true);

        try {
            const res = await api.delete('cart', { key });

            apply(res);
            toast(res.message);
        } catch (e) {
            toast(e.message);
        } finally {
            setBusy(false);
        }
    };

    const step = (key, d) => {
        setQtys((q) => ({
            ...q,
            [key]: String(
                Math.max(1, (parseInt(q[key], 10) || 1) + d)
            ),
        }));
    };

    if (loading && !data) {
        return <div style={{ minHeight: '50vh' }} />;
    }

    const items = data?.items || [];

    // Free shipping calculation
    const freeShippingMin = Number(data?.free_shipping_min || 0);
    const shippingFee = Number(data?.shipping_fee || 0);
    const subtotal = Number(data?.subtotal || 0);

    const freeShippingAvailable = freeShippingMin > 0;

    const remainingForFreeShipping = Math.max(
        0,
        freeShippingMin - subtotal
    );

    const hasFreeShipping =
        freeShippingAvailable && remainingForFreeShipping <= 0;

    return (
        <>
            <section className="page-head">
                <div className="container">
                    <div className="crumbs">
                        <Link to="/">Home</Link>
                        <span className="sep">›</span>
                        <span>Shopping cart</span>
                    </div>

                    <h1>Your cart</h1>

                    <p>
                        {data?.count || 0}{' '}
                        {plural('item', data?.count || 0)}
                    </p>
                </div>
            </section>

            <section className="section">
                <div className="container">
                    {items.length === 0 ? (
                        <div
                            style={{
                                textAlign: 'center',
                                padding: 'var(--s8) 0',
                            }}
                        >
                            <p
                                style={{
                                    color: 'var(--fg-mute)',
                                    marginBottom: 'var(--s5)',
                                }}
                            >
                                Your cart is empty.
                            </p>

                            <Link
                                to="/shop"
                                className="btn btn--indigo"
                            >
                                Start shopping →
                            </Link>
                        </div>
                    ) : (
                        <div className="cart-layout">
                            <div>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        update();
                                    }}
                                >
                                    <div className="cart-list">
                                        {items.map((item) => (
                                            <article
                                                className="cart-row"
                                                key={item.key}
                                            >
                                                <div className="pic">
                                                    <img
                                                        src={item.image}
                                                        alt={
                                                            item.color
                                                                ? `${item.name} - ${item.color}`
                                                                : item.name
                                                        }
                                                    />
                                                </div>

                                                <div className="info">
                                                    <Link
                                                        to={`/product/${item.slug}`}
                                                        className="name"
                                                    >
                                                        {item.name}
                                                    </Link>

                                                    {item.color && (
                                                        <div
                                                            className="variant"
                                                            style={{
                                                                display: 'inline-block',
                                                                marginTop: 4,
                                                                padding: '2px 10px',
                                                                border: '1px solid #d1d5db',
                                                                borderRadius: 999,
                                                                fontWeight: 600,
                                                                fontSize: 13,
                                                                color: '#111',
                                                            }}
                                                        >
                                                            Colour: {item.color}
                                                        </div>
                                                    )}

                                                    <div className="variant">
                                                        {rupees(item.unit_price)} /{' '}
                                                        {item.unit_label}
                                                    </div>

                                                    {item.adjusted && (
                                                        <div
                                                            style={{
                                                                marginTop: 4,
                                                                fontSize: 12,
                                                                fontWeight: 600,
                                                                color: '#b45309',
                                                            }}
                                                        >
                                                            Only {item.max} available
                                                            {item.color
                                                                ? ` in ${item.color}`
                                                                : ''}{' '}
                                                            — quantity adjusted.
                                                        </div>
                                                    )}
                                                </div>

                                                <div className="qty">
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            step(item.key, -1)
                                                        }
                                                        aria-label="Decrease"
                                                    >
                                                        −
                                                    </button>

                                                    <input
                                                        type="text"
                                                        value={
                                                            qtys[item.key] ??
                                                            item.qty
                                                        }
                                                        inputMode="numeric"
                                                        aria-label="Quantity"
                                                        onChange={(e) =>
                                                            setQtys({
                                                                ...qtys,
                                                                [item.key]:
                                                                    e.target.value.replace(
                                                                        /\D/g,
                                                                        ''
                                                                    ),
                                                            })
                                                        }
                                                    />

                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            step(item.key, 1)
                                                        }
                                                        aria-label="Increase"
                                                    >
                                                        +
                                                    </button>
                                                </div>

                                                <span className="subtotal">
                                                    {rupees(item.line_total)}
                                                </span>

                                                <button
                                                    type="button"
                                                    className="remove"
                                                    aria-label="Remove"
                                                    disabled={busy}
                                                    onClick={() =>
                                                        remove(item.key)
                                                    }
                                                >
                                                    ✕
                                                </button>
                                            </article>
                                        ))}
                                    </div>

                                    <div
                                        style={{
                                            marginTop: 'var(--s5)',
                                            display: 'flex',
                                            gap: 'var(--s3)',
                                            flexWrap: 'wrap',
                                        }}
                                    >
                                        <Link
                                            to="/shop"
                                            className="btn btn--ghost"
                                        >
                                            ← Continue shopping
                                        </Link>

                                        <button
                                            type="submit"
                                            className="btn btn--ghost"
                                            disabled={busy}
                                        >
                                            Update cart
                                        </button>
                                    </div>
                                </form>
                            </div>

                            <aside className="cart-summary">
                                <h3>Order summary</h3>

                                {/* Free shipping progress */}
                                {freeShippingAvailable && (
                                    <div
                                        style={{
                                            padding: '12px 14px',
                                            marginBottom: 16,
                                            borderRadius: 8,
                                            background: hasFreeShipping
                                                ? '#ecfdf5'
                                                : '#eff6ff',
                                            color: hasFreeShipping
                                                ? '#047857'
                                                : '#1d4ed8',
                                            fontSize: 13,
                                            fontWeight: 600,
                                        }}
                                    >
                                        {hasFreeShipping
                                            ? '✓ You have unlocked free shipping!'
                                            : `Add ${rupees(
                                                remainingForFreeShipping
                                            )} more to unlock free shipping.`}
                                    </div>
                                )}

                                <div className="cart-line">
                                    <span>
                                        Subtotal · {data.count} items
                                    </span>

                                    <span
                                        style={{
                                            fontFamily: 'var(--ff-display)',
                                            fontWeight: 600,
                                            color: 'var(--ink)',
                                        }}
                                    >
                                        {rupees(data.subtotal)}
                                    </span>
                                </div>

                                {/* Shipping */}
                                {shippingFee > 0 && (
                                    <div className="cart-line">
                                        <span>Shipping</span>

                                        <span
                                            style={{
                                                fontFamily: 'var(--ff-display)',
                                                fontWeight: 600,
                                                color: 'var(--ink)',
                                            }}
                                        >
                                            {Number(data.shipping) <= 0
                                                ? 'Free'
                                                : rupees(data.shipping)}
                                        </span>
                                    </div>
                                )}

                                {/* Online payment discount */}
                                {data.online_save > 0 && (
                                    <p
                                        style={{
                                            fontSize: 13,
                                            color: 'var(--emerald)',
                                            fontWeight: 600,
                                            marginTop: 8,
                                        }}
                                    >
                                        💳 Pay online at checkout and save{' '}
                                        {rupees(data.online_save)} (
                                        {data.online_percent_label}% OFF)
                                    </p>
                                )}

                                <div className="cart-line is-total">
                                    <span>Total</span>
                                    <span>{rupees(data.total)}</span>
                                </div>

                                <Link
                                    to="/checkout"
                                    className="btn btn--indigo btn--block"
                                >
                                    Proceed to checkout →
                                </Link>
                            </aside>
                        </div>
                    )}
                </div>
            </section>
        </>
    );
}
