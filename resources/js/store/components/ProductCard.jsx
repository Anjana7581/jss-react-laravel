import { Link, useNavigate } from 'react-router-dom';
import { useStore } from '../lib/StoreContext';
import { Heart } from './icons';
import { plural } from '../lib/format';

const money = (n) => '₹' + Number(n).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

export default function ProductCard({ product: p }) {
    const { user, wishlistIds, toggleWishlist, toast, site } = useStore();
    const navigate = useNavigate();
    const url = `/product/${p.slug}`;
    const wished = wishlistIds.includes(p.id);
    const vCount = p.variants.length;
    const lowStock = p.available > 0 && p.available <= 5;
    const img = p.image || site.placeholder;

    const onHeart = async (e) => {
        e.preventDefault();
        try {
            await toggleWishlist(p.id);
        } catch (err) {
            toast(err.message);
        }
    };

    return (
        <article className="o-card">
            <div className="o-card__img">
                <div className="o-badges">
                    {p.on_sale ? (
                        <span className="o-badge">{p.discount_percent}% OFF</span>
                    ) : p.badge ? (
                        <span className="o-badge">{p.badge}</span>
                    ) : null}
                    {p.is_new && <span className="o-badge o-badge--new">NEW!</span>}
                </div>

                {user && !user.is_admin ? (
                    <button
                        type="button"
                        onClick={onHeart}
                        className={`o-heart ${wished ? 'is-on' : ''}`}
                        aria-label={wished ? 'Remove from wishlist' : 'Add to wishlist'}
                    >
                        <Heart filled={wished} />
                    </button>
                ) : (
                    <Link to="/signin" className="o-heart" title="Sign in to save to wishlist" aria-label="Sign in to save to wishlist">
                        <Heart />
                    </Link>
                )}

                <Link to={url} style={{ display: 'block', height: '100%' }}>
                    <img src={img} alt={p.name} loading="lazy" />
                </Link>
                {p.available <= 0 && <div className="o-oos">Out of stock</div>}
            </div>

            <Link to={url} className="o-card__name">{p.name}</Link>
            <div className="o-card__brand">{p.brand}</div>
            <div className="o-card__price">
                <b>{money(p.price)}</b>
                {p.on_sale && <s>{money(p.original_price)}</s>}
            </div>

            {vCount > 0 && (
                <Link to={url} className="o-card__vars" aria-label={`${vCount} colour options`}>
                    <span className="o-card__dots">
                        {p.variants.slice(0, 4).map((v, i) => (
                            <span key={i} className={`o-card__dot ${v.stock <= 0 ? 'is-out' : ''}`} title={v.name + (v.stock <= 0 ? ' (out of stock)' : '')}>
                                {v.image ? <img src={v.image} alt={v.name} loading="lazy" /> : (v.name || '').slice(0, 1).toUpperCase()}
                            </span>
                        ))}
                        {vCount > 4 && <span className="o-card__dot o-card__dot--more">+{vCount - 4}</span>}
                    </span>
                    <span className="o-card__vtext">{vCount} {plural('colour', vCount)}</span>
                </Link>
            )}

            {lowStock && <div className="o-card__low">Only {p.available} left</div>}
        </article>
    );
}
