
import { useEffect, useMemo, useRef, useState } from 'react';
import {
    Link,
    useNavigate,
    useParams,
    useSearchParams,
} from 'react-router-dom';
import { api } from '../lib/api';
import { useApi, usePageMeta } from '../lib/hooks';
import { useStore } from '../lib/StoreContext';
import { money2, plural, limit } from '../lib/format';
import ProductCard from '../components/ProductCard';
import Qty from '../components/Qty';
import { BagSmall, Heart } from '../components/icons';
import NotFound from './NotFound';

const PAYMENTS = ['Cash on delivery', 'UPI', 'Cards'];

export default function Product() {
    const { slug } = useParams();
    const [searchParams] = useSearchParams();
    const variantParam = searchParams.get('variant');

    const {
        site,
        user,
        wishlistItems,
        isWishlisted,
        toggleWishlist,
        setCartCount,
        toast,
    } = useStore();

    const navigate = useNavigate();

    const { data, loading, error, reload } = useApi(
        (signal) =>
            api.get(
                `products/${encodeURIComponent(slug)}`,
                null,
                signal
            ),
        [slug]
    );

    const [sel, setSel] = useState(0);
    const [photoIdx, setPhotoIdx] = useState(0);
    const [qty, setQty] = useState(1);
    const [stockMsg, setStockMsg] = useState(null);
    const [rvFilter, setRvFilter] = useState('all');
    const [busy, setBusy] = useState(false);

    const dlg = useRef(null);

    const [rv, setRv] = useState({
        rating: '5',
        title: '',
        comment: '',
    });

    const [rvErr, setRvErr] = useState(null);

    const p = data?.product;

    usePageMeta(
        p ? `${p.name} — ${site.name}` : undefined,
        p
            ? limit(
                p.description.replace(/<[^>]*>/g, ''),
                150
            )
            : undefined
    );

    // New product page -> start from the default option.
    useEffect(() => {
        setSel(0);
        setPhotoIdx(0);
        setQty(1);
        setStockMsg(null);
        setRvFilter('all');
    }, [slug]);

    const option = p?.options?.[sel];
    const photos = p?.photos || [];

    // Select the saved wishlist variant when the URL contains ?variant=ID.
    // This effect is deliberately placed before conditional returns so hook
    // order remains consistent on every render.
    useEffect(() => {
        if (!p?.options?.length) return;

        if (!variantParam) {
            setSel(0);
            setPhotoIdx(0);
            setQty(1);
            setStockMsg(null);
            return;
        }

        const index = p.options.findIndex(
            (o) => Number(o.id) === Number(variantParam)
        );

        // If the URL contains an invalid variant ID, use the default option.
        if (index < 0) {
            setSel(0);
            setPhotoIdx(0);
            setQty(1);
            setStockMsg(null);
            return;
        }

        const selected = p.options[index];
        setSel(index);

        const imageIndex = photos.findIndex(
            (ph) => Number(ph.variant_id || 0) === Number(selected.id)
        );

        const fallbackIndex = photos.findIndex(
            (ph) => !ph.variant_id
        );

        setPhotoIdx(
            imageIndex >= 0
                ? imageIndex
                : Math.max(0, fallbackIndex)
        );

        setQty(1);
        setStockMsg(null);
    }, [p, variantParam]);

    /**
     * Select a product variant.
     */
    const applyOption = (index) => {
        if (!p?.options?.[index]) return;

        const o = p.options[index];

        setSel(index);

        const i = photos.findIndex(
            (ph) =>
                Number(ph.variant_id || 0) ===
                Number(o.id || 0)
        );

        const fallback = photos.findIndex(
            (ph) => !ph.variant_id
        );

        setPhotoIdx(
            i >= 0 ? i : Math.max(0, fallback)
        );

        setQty((q) =>
            o.stock > 0
                ? Math.min(
                    Math.max(1, parseInt(q, 10) || 1),
                    o.stock
                )
                : 1
        );

        setStockMsg(null);
    };

    /**
     * Select image and its matching variant.
     */
    const pickPhoto = (i) => {
        setPhotoIdx(i);

        const vid = Number(
            photos[i]?.variant_id || 0
        );

        const idx = p.options.findIndex(
            (o) => Number(o.id || 0) === vid
        );

        if (p.has_variants && idx >= 0) {
            applyOption(idx);
            setPhotoIdx(i);
        }
    };

    /**
     * Variant specifications.
     */
    const specs = useMemo(() => {
        if (!option) return [];

        return option.specifications?.length
            ? option.specifications
            : p?.specifications || [];
    }, [option, p]);

    /**
     * Variant description.
     */
    const description = option
        ? (
            (option.description || '').trim() ||
            p.description
        )
        : '';

    /**
     * WhatsApp order link.
     */
    const wa = useMemo(() => {
        if (!p || !option) return '#';

        return (
            p.wa_base +
            encodeURIComponent(
                ` Selected option: ${option.name}. SKU: ${option.sku || ''}. Price: ${money2(option.price)}.`
            )
        );
    }, [p, option]);

    if (error?.status === 404) {
        return <NotFound />;
    }

    if (loading || !p) {
        return <div style={{ minHeight: '70vh' }} />;
    }

    /**
     * Check wishlist status for the currently selected variant.
     *
     * If variant A is saved, selecting variant B will not
     * incorrectly show variant B as saved.
     */
    const selectedVariantId = Number(option?.id || 0);
    const wished = Array.isArray(wishlistItems)
        ? wishlistItems.some((item) => (
            Number(item.product_id ?? item.productId) === Number(p.id) &&
            Number(item.variant_id ?? item.variantId ?? 0) === selectedVariantId
        ))
        : isWishlisted(p.id, option?.id || null);

    const isCustomer = user && !user.is_admin;

    /**
     * Share product.
     */
    const share = async () => {
        const shareData = {
            title: p.name,
            text: p.share_text,
            url: data.url,
        };

        if (navigator.share) {
            navigator.share(shareData).catch(() => {});
            return;
        }

        try {
            await navigator.clipboard.writeText(data.url);
            toast('Link copied');
        } catch (e) {
            toast(data.url);
        }
    };

    /**
     * Add selected variant to cart.
     */
    const add = async (buyNow) => {
        if (!option || option.stock < 1) {
            setStockMsg({
                text: 'Please select an option that is in stock.',
                ok: false,
            });
            return;
        }

        const quantity = Math.max(
            1,
            parseInt(qty, 10) || 1
        );

        if (quantity > option.stock) {
            setStockMsg({
                text: `Only ${option.stock} units are available.`,
                ok: false,
            });
            return;
        }

        setBusy(true);

        try {
            const res = await api.post('cart/add', {
                product_id: p.id,
                variant_id: option.id || null,
                qty: quantity,
            });

            setCartCount(res.cart_count);

            if (buyNow) {
                navigate('/cart');
            } else {
                toast(res.message);
            }
        } catch (e) {
            toast(e.message);
        } finally {
            setBusy(false);
        }
    };

    /**
     * Add/remove the currently selected variant from wishlist.
     */
    const heart = async (e) => {
        e.preventDefault();

        if (!isCustomer) {
            navigate('/signin');
            return;
        }

        try {
            await toggleWishlist(
                p.id,
                option?.id || null
            );
        } catch (err) {
            toast(err.message);
        }
    };

    /**
     * Submit product review.
     */
    const submitReview = async (e) => {
        e.preventDefault();
        setRvErr(null);

        try {
            const res = await api.post(
                `products/${p.id}/review`,
                {
                    rating: Number(rv.rating),
                    title: rv.title,
                    comment: rv.comment,
                }
            );

            dlg.current?.close();

            setRv({
                rating: '5',
                title: '',
                comment: '',
            });

            toast(res.message);
            reload();
        } catch (err) {
            setRvErr(err.all().join(' '));
        }
    };

    const { reviews } = data;

    const shownReviews = reviews.items.filter(
        (r) =>
            rvFilter === 'all' ||
            String(r.rating) === rvFilter
    );

    return (
        <>
            <div className="o-wrap">

                <div className="o-crumbs">
                    <div>
                        <Link to="/">Home</Link>
                        {' / '}
                        <Link to="/shop">Products</Link>
                        {' / '}
                        <span className="cur">{p.name}</span>
                    </div>

                    <span className="code">
                        Product Code: {p.sku}
                    </span>
                </div>

                <section className="o-pdp">

                    {/* GALLERY */}
                    <div className="o-gal">

                        <div className="gallery-thumbs" id="oThumbs">
                            {photos.map((ph, i) => (
                                <button
                                    key={i}
                                    type="button"
                                    className={
                                        i === photoIdx
                                            ? 'is-active'
                                            : ''
                                    }
                                    onClick={() => pickPhoto(i)}
                                    aria-label={`Photo ${i + 1}`}
                                >
                                    <img src={ph.url} alt="" />
                                </button>
                            ))}
                        </div>

                        <figure className="o-gal__main gallery-main">

                            <div className="o-fab">

                                {isCustomer ? (
                                    <button
                                        type="button"
                                        onClick={heart}
                                        className={`o-heart ${wished ? 'is-on' : ''}`}
                                        aria-label={
                                            wished
                                                ? 'Remove from wishlist'
                                                : 'Add to wishlist'
                                        }
                                        aria-pressed={wished}
                                    >
                                        <Heart filled={wished} />
                                    </button>
                                ) : (
                                    <Link
                                        to="/signin"
                                        className="o-heart"
                                        aria-label="Sign in to save to wishlist"
                                    >
                                        <Heart />
                                    </Link>
                                )}

                                <button
                                    type="button"
                                    className="o-heart"
                                    onClick={share}
                                    aria-label="Share this product"
                                >
                                    <svg
                                        width="18"
                                        height="18"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                    >
                                        <path d="M12 3v12M8 7l4-4 4 4M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7" />
                                    </svg>
                                </button>

                            </div>

                            <img
                                id="main-photo"
                                src={photos[photoIdx]?.url}
                                alt={p.name}
                                style={{ cursor: 'pointer' }}
                                title="Select the matching product option"
                            />

                        </figure>
                    </div>

                    {/* BUY BOX */}
                    <div className="o-info">

                        <h1>{p.name}</h1>

                        {p.brand && (
                            <div className="brand">
                                {p.brand}
                            </div>
                        )}

                        <div className="o-priceline" id="oPriceLine">
                            <span className="now">
                                {money2(option.price)}
                            </span>

                            {option.onSale && (
                                <s>
                                    {money2(option.originalPrice)}
                                </s>
                            )}

                            {option.onSale && (
                                <span className="off">
                                    {option.discount}% OFF
                                </span>
                            )}
                        </div>

                        <hr className="o-rule" />

                        {/* VARIANT SELECTOR */}
                        {p.has_variants && (
                            <>
                                <div
                                    className="o-option-picker"
                                    style={{ margin: '18px 0' }}
                                >
                                    <div
                                        style={{
                                            fontSize: 14,
                                            fontWeight: 600,
                                            marginBottom: 10,
                                        }}
                                    >
                                        Available options

                                        <span
                                            style={{
                                                fontWeight: 400,
                                                color: '#6b7280',
                                            }}
                                        >
                                            {' — '}
                                            {option.name}
                                        </span>
                                    </div>

                                    <div
                                        className="o-option-grid"
                                        style={{
                                            display: 'grid',
                                            gridTemplateColumns:
                                                'repeat(auto-fill,minmax(105px,1fr))',
                                            gap: 9,
                                        }}
                                    >
                                        {p.options.map((o, i) => (
                                            <button
                                                key={i}
                                                type="button"
                                                className={`o-option-card ${i === sel ? 'is-selected' : ''}`}
                                                onClick={() => applyOption(i)}
                                                aria-pressed={i === sel}
                                                style={{
                                                    textAlign: 'left',
                                                    border: `1px solid ${i === sel ? '#2563eb' : '#d1d5db'}`,
                                                    boxShadow: i === sel
                                                        ? '0 0 0 1px #2563eb'
                                                        : 'none',
                                                    borderRadius: 10,
                                                    padding: 8,
                                                    background: '#fff',
                                                    cursor: 'pointer',
                                                    minWidth: 0,
                                                }}
                                            >
                                                <img
                                                    src={o.image || site.placeholder}
                                                    alt={o.name}
                                                    style={{
                                                        width: '100%',
                                                        height: 78,
                                                        objectFit: 'contain',
                                                        marginBottom: 7,
                                                    }}
                                                />

                                                <span
                                                    style={{
                                                        display: 'block',
                                                        fontSize: 12,
                                                        fontWeight: 600,
                                                        lineHeight: 1.35,
                                                        minHeight: 32,
                                                    }}
                                                >
                                                    {o.name || `Option ${i + 1}`}
                                                </span>

                                                <strong
                                                    style={{
                                                        display: 'block',
                                                        fontSize: 13,
                                                        marginTop: 5,
                                                    }}
                                                >
                                                    {money2(o.price)}
                                                </strong>

                                                {o.onSale && (
                                                    <s
                                                        style={{
                                                            display: 'block',
                                                            color: '#6b7280',
                                                            fontSize: 11,
                                                        }}
                                                    >
                                                        {money2(o.originalPrice)}
                                                    </s>
                                                )}

                                                <small
                                                    style={{
                                                        display: 'block',
                                                        marginTop: 4,
                                                        color: o.stock > 0
                                                            ? '#047857'
                                                            : '#dc2626',
                                                    }}
                                                >
                                                    {o.stock > 0
                                                        ? 'In stock'
                                                        : 'Out of stock'}
                                                </small>
                                            </button>
                                        ))}
                                    </div>
                                </div>

                                <p
                                    style={{
                                        marginTop: 8,
                                        fontSize: 13,
                                        color: stockMsg
                                            ? (stockMsg.ok ? '#059669' : '#dc2626')
                                            : option.stock > 0
                                                ? '#059669'
                                                : '#dc2626',
                                    }}
                                >
                                    {stockMsg
                                        ? stockMsg.text
                                        : option.stock > 0
                                            ? `${option.stock} available`
                                            : 'This option is currently out of stock.'}
                                </p>

                                <hr className="o-rule" />
                            </>
                        )}

                        <div
                            className="o-feats"
                            style={{
                                borderTop: 0,
                                paddingTop: 0,
                            }}
                        >
                            <div>
                                <svg
                                    width="20"
                                    height="20"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.6"
                                >
                                    <path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z" />
                                    <circle cx="7" cy="18" r="1.6" />
                                    <circle cx="17" cy="18" r="1.6" />
                                </svg>
                                Free Delivery on all orders
                            </div>

                            <div>
                                <svg
                                    width="20"
                                    height="20"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.6"
                                >
                                    <rect x="5" y="11" width="14" height="10" rx="2" />
                                    <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                                </svg>
                                {site.online_percent > 0
                                    ? `Extra ${site.online_percent_label}% OFF on online payment`
                                    : 'Secure Payment'}
                            </div>

                            <div>
                                <svg
                                    width="20"
                                    height="20"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.6"
                                >
                                    <rect x="2" y="6" width="20" height="12" rx="2" />
                                    <circle cx="12" cy="12" r="2.5" />
                                </svg>
                                Pay on Delivery
                            </div>
                        </div>

                        {/* CART BUTTONS */}
                        {p.total_stock > 0 ? (
                            <>
                                <div className="o-cta">
                                    <Qty
                                        value={qty}
                                        onChange={setQty}
                                        max={Math.max(1, option.stock)}
                                    />

                                    <button
                                        type="button"
                                        className="o-btn"
                                        disabled={busy}
                                        onClick={() => add(false)}
                                    >
                                        <BagSmall />
                                        Add to cart
                                    </button>
                                </div>

                                <button
                                    type="button"
                                    className="o-btn o-btn--green o-btn--block"
                                    disabled={busy}
                                    onClick={() => add(true)}
                                >
                                    » Buy now
                                </button>
                            </>
                        ) : (
                            <button
                                type="button"
                                className="o-btn o-btn--block"
                                disabled
                                style={{
                                    opacity: 0.55,
                                    cursor: 'not-allowed',
                                }}
                            >
                                Out of stock
                            </button>
                        )}

                        {/* WHATSAPP */}
                        <a
                            id="wa-order"
                            href={wa}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="o-btn o-btn--block"
                            style={{
                                marginTop: 14,
                                borderColor: '#d1d5db',
                            }}
                        >
                            <svg
                                width="18"
                                height="18"
                                viewBox="0 0 24 24"
                                fill="#25d366"
                            >
                                <circle cx="12" cy="12" r="11" />
                                <path
                                    fill="#fff"
                                    d="M12 5.5a6.5 6.5 0 0 0-5.6 9.8L5.5 18.5l3.3-.9A6.5 6.5 0 1 0 12 5.5zm3.3 9.2c-.1.4-.8.8-1.2.8-.3 0-.7.1-2.1-.5-1.8-.8-3-2.6-3.1-2.7-.1-.1-.7-.9-.7-1.8s.5-1.3.6-1.5c.2-.2.3-.2.5-.2h.3c.1 0 .3 0 .4.3l.5 1.3c0 .1.1.2 0 .3l-.2.3-.3.3c-.1.1-.2.2-.1.4.1.2.5.8 1 1.2.7.6 1.2.8 1.4.9.2.1.3.1.4-.1l.5-.6c.1-.1.3-.1.4-.1l1.2.6c.2.1.3.1.3.2.1.1.1.4 0 .6z"
                                />
                            </svg>
                            Enquire via WhatsApp
                        </a>

                        <div className="o-pay">
                            Pay Securely Using:

                            <div className="o-chips">
                                {PAYMENTS.map((x) => (
                                    <span
                                        key={x}
                                        className="o-chip"
                                    >
                                        {x}
                                    </span>
                                ))}
                            </div>
                        </div>

                    </div>
                </section>

                {/* DETAILS */}
                <section
                    className="o-details"
                    id="oProductDetails"
                >
                    <div id="oDetailsSpecs">
                        {specs.length > 0 && (
                            <div>
                                <h2>Details</h2>

                                <table>
                                    <tbody>
                                        {specs.map((r, i) => (
                                            <tr key={i}>
                                                <td>{r.label}</td>
                                                <td>{r.value}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </div>

                    <div id="oDetailsDescription">
                        {description && (
                            <div>
                                <h2>About this product</h2>
                                <p style={{ whiteSpace: 'pre-line' }}>
                                    {description}
                                </p>
                            </div>
                        )}
                    </div>
                </section>

                {/* RELATED PRODUCTS */}
                {data.related.length > 0 && (
                    <section className="o-related">
                        <h2>You May Also Like</h2>

                        <div className="o-grid">
                            {data.related.map((r) => (
                                <ProductCard
                                    key={r.id}
                                    product={r}
                                />
                            ))}
                        </div>
                    </section>
                )}

                {/* REVIEWS */}
                <section className="o-reviews">
                    <h2>Customer Reviews</h2>

                    <div className="o-rv">

                        <div className="o-rv__box">
                            <div className="o-rv__avg">
                                {Number(reviews.average).toFixed(1)}
                            </div>

                            <div
                                className={`o-rv__stars ${reviews.count ? 'has' : ''}`}
                            >
                                ★★★★★
                            </div>

                            <div style={{ fontWeight: 500 }}>
                                Based on {reviews.count}{' '}
                                {plural('review', reviews.count)}
                                {' • Verified Purchases Only'}
                            </div>

                            <div style={{ marginTop: 22 }}>
                                {[5, 4, 3, 2, 1].map((s) => {
                                    const n =
                                        reviews.distribution[s] || 0;

                                    return (
                                        <div className="o-bar" key={s}>
                                            <span>
                                                {s}{' '}
                                                <span style={{ color: '#f5a623' }}>
                                                    ★
                                                </span>
                                            </span>

                                            <i>
                                                <b
                                                    style={{
                                                        width: `${
                                                            reviews.count
                                                                ? Math.round(
                                                                    (n / reviews.count) * 100
                                                                )
                                                                : 0
                                                        }%`,
                                                    }}
                                                />
                                            </i>

                                            <span
                                                style={{
                                                    color: '#6b7280',
                                                    textAlign: 'right',
                                                }}
                                            >
                                                {n}
                                            </span>
                                        </div>
                                    );
                                })}
                            </div>

                            {data.can_review && (
                                <>
                                    <button
                                        type="button"
                                        className="o-btn o-btn--solid o-btn--block"
                                        onClick={() =>
                                            dlg.current?.showModal()
                                        }
                                    >
                                        Submit your review
                                    </button>

                                    <Link
                                        className="o-rv__link"
                                        to="/account/orders"
                                    >
                                        Manage your submissions
                                    </Link>
                                </>
                            )}
                        </div>

                        <div>
                            <div
                                className="o-rv__chips"
                                id="oRvChips"
                            >
                                <button
                                    type="button"
                                    className={
                                        rvFilter === 'all' ? 'is-on' : ''
                                    }
                                    onClick={() => setRvFilter('all')}
                                >
                                    All
                                </button>

                                {[5, 4, 3, 2, 1].map((s) => (
                                    <button
                                        key={s}
                                        type="button"
                                        className={
                                            rvFilter === String(s)
                                                ? 'is-on'
                                                : ''
                                        }
                                        onClick={() =>
                                            setRvFilter(String(s))
                                        }
                                    >
                                        {s}{' '}
                                        {s === 1 ? 'star' : 'stars'}
                                    </button>
                                ))}
                            </div>

                            <div
                                className="o-rv__list"
                                id="oRvList"
                            >
                                {shownReviews.map((r) => (
                                    <div
                                        className="o-rv__item"
                                        key={r.id}
                                    >
                                        <div
                                            className="o-stars"
                                            style={{ fontSize: 14 }}
                                        >
                                            {'★'.repeat(r.rating)}
                                            {'☆'.repeat(5 - r.rating)}
                                        </div>

                                        <b>{r.user}</b>

                                        <span
                                            style={{
                                                fontSize: 12,
                                                color: '#047857',
                                            }}
                                        >
                                            ✓ Verified Purchase
                                        </span>

                                        <small>{r.date}</small>

                                        {r.title && (
                                            <b
                                                style={{
                                                    display: 'block',
                                                    marginTop: 4,
                                                }}
                                            >
                                                {r.title}
                                            </b>
                                        )}

                                        <p>{r.comment}</p>
                                    </div>
                                ))}

                                {shownReviews.length === 0 && (
                                    <div
                                        className="o-rv__empty"
                                        id="oRvEmpty"
                                    >
                                        No reviews found for this filter.
                                    </div>
                                )}
                            </div>
                        </div>

                    </div>
                </section>
            </div>

            {/* REVIEW DIALOG */}
            <dialog
                className="o-dialog"
                id="oReviewDialog"
                ref={dlg}
            >
                <form
                    id="oReviewForm"
                    onSubmit={submitReview}
                >
                    <h3>Write a review</h3>

                    {rvErr && (
                        <p
                            style={{
                                color: '#b91c1c',
                                fontSize: 13,
                            }}
                        >
                            {rvErr}
                        </p>
                    )}

                    <label htmlFor="rvRating">
                        Rating
                    </label>

                    <select
                        id="rvRating"
                        value={rv.rating}
                        onChange={(e) =>
                            setRv({
                                ...rv,
                                rating: e.target.value,
                            })
                        }
                        required
                    >
                        {[5, 4, 3, 2, 1].map((n) => (
                            <option key={n} value={n}>
                                {n}
                            </option>
                        ))}
                    </select>

                    <label htmlFor="rvTitle">
                        Title (optional)
                    </label>

                    <input
                        id="rvTitle"
                        type="text"
                        maxLength={100}
                        value={rv.title}
                        onChange={(e) =>
                            setRv({
                                ...rv,
                                title: e.target.value,
                            })
                        }
                    />

                    <label htmlFor="rvText">
                        Your review
                    </label>

                    <textarea
                        id="rvText"
                        rows={4}
                        required
                        minLength={5}
                        maxLength={1000}
                        value={rv.comment}
                        onChange={(e) =>
                            setRv({
                                ...rv,
                                comment: e.target.value,
                            })
                        }
                    />

                    <div className="o-dialog__row">
                        <button
                            type="button"
                            className="o-btn"
                            onClick={() => dlg.current?.close()}
                        >
                            Cancel
                        </button>

                        <button
                            type="submit"
                            className="o-btn o-btn--solid"
                            style={{ flex: 1 }}
                        >
                            Submit
                        </button>
                    </div>
                </form>
            </dialog>
        </>
    );
}
