
import { Link } from 'react-router-dom';
import { useStore } from '../lib/StoreContext';
import { Heart } from './icons';
import { plural } from '../lib/format';

const money = (n) =>
    '₹' + Number(n || 0).toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

export default function ProductCard({
    product: p,
    variantId = null,
    isWishlistItem = false,
}) {
    const {
        user,
        toggleWishlist,
        removeWishlistItem,
        isWishlisted,
        toast,
        site,
    } = useStore();

    const url = variantId
        ? `/product/${p.slug}?variant=${encodeURIComponent(variantId)}`
        : `/product/${p.slug}`;

    const variants = p.variants || [];
    const vCount = variants.length;

    // Wishlist page items remain highlighted even while context is loading.
    const wished = isWishlistItem || (
        isWishlisted
            ? isWishlisted(p.id, variantId)
            : false
    );

    const selectedVariant = variantId !== null
        ? variants.find((v) => Number(v.id) === Number(variantId))
        : null;

    const lowStock = p.available > 0 && p.available <= 5;
    const img = selectedVariant?.image || p.image || site?.placeholder;

    const onHeart = async (e) => {
        e.preventDefault();
        e.stopPropagation();

        if (!user || user.is_admin) return;

        try {
            if (wished) {
                await removeWishlistItem(p.id, variantId);
            } else {
                await toggleWishlist(p.id, variantId);
            }
        } catch (err) {
            toast(err.message || 'Unable to update wishlist.');
        }
    };

    return (
        <article className="o-card">
            <div className="o-card__img">
                <div className="o-badges">
                    {p.on_sale ? (
                        <span className="o-badge">
                            {p.discount_percent}% OFF
                        </span>
                    ) : p.badge ? (
                        <span className="o-badge">{p.badge}</span>
                    ) : null}

                    {p.is_new && (
                        <span className="o-badge o-badge--new">
                            NEW!
                        </span>
                    )}
                </div>

                {user && !user.is_admin ? (
                    <button
                        type="button"
                        onClick={onHeart}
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
                        title="Sign in to save to wishlist"
                        aria-label="Sign in to save to wishlist"
                    >
                        <Heart />
                    </Link>
                )}

                <Link
                    to={url}
                    style={{ display: 'block', height: '100%' }}
                >
                    <img
                        src={img}
                        alt={p.name}
                        loading="lazy"
                    />
                </Link>

                {p.available <= 0 && (
                    <div className="o-oos">Out of stock</div>
                )}
            </div>

            <Link to={url} className="o-card__name">
                {p.name}
            </Link>

            <div className="o-card__brand">
                {p.brand}
            </div>

            {selectedVariant && (
                <div className="o-card__brand">
                    Saved option: {selectedVariant.name}
                </div>
            )}

            <div className="o-card__price">
                <b>{money(selectedVariant?.price ?? p.price)}</b>

                {p.on_sale && (
                    <s>{money(p.original_price)}</s>
                )}
            </div>

            {!variantId && vCount > 0 && (
                <Link
                    to={url}
                    className="o-card__vars"
                    aria-label={`${vCount} colour options`}
                >
                    <span className="o-card__dots">
                        {variants.slice(0, 4).map((v, i) => (
                            <span
                                key={v.id ?? i}
                                className={`o-card__dot ${
                                    v.stock <= 0 ? 'is-out' : ''
                                }`}
                                title={
                                    v.name +
                                    (v.stock <= 0 ? ' (out of stock)' : '')
                                }
                            >
                                {v.image ? (
                                    <img
                                        src={v.image}
                                        alt={v.name}
                                        loading="lazy"
                                    />
                                ) : (
                                    (v.name || '').slice(0, 1).toUpperCase()
                                )}
                            </span>
                        ))}

                        {vCount > 4 && (
                            <span className="o-card__dot o-card__dot--more">
                                +{vCount - 4}
                            </span>
                        )}
                    </span>

                    <span className="o-card__vtext">
                        {vCount} {plural('colour', vCount)}
                    </span>
                </Link>
            )}

            {lowStock && (
                <div className="o-card__low">
                    Only {p.available} left
                </div>
            )}
        </article>
    );
}
