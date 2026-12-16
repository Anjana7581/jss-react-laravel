import { useState } from 'react';
import { Link } from 'react-router-dom';
import { api } from '../lib/api';
import { useApi, usePageMeta } from '../lib/hooks';
import { useStore } from '../lib/StoreContext';
import { plural, limit } from '../lib/format';
import SmartLink from '../components/SmartLink';
import ProductCard from '../components/ProductCard';
import Marquee from '../components/Marquee';
import { Chev } from '../components/icons';
import { useSlider } from '../components/Slider';

// Texts that were hard-coded in the approved design
const TESTIMONIALS = [
    { text: "The perfect blend of form and function. It's exactly what I was looking for and has quickly become a staple in my daily routine. Highly recommended for anyone who values true craftsmanship.", name: 'Sidharth Ravi' },
    { text: 'Delivery was quick and the quality honestly beats what I paid for. Packaging was neat and the colour matched the photos perfectly.', name: 'Aswin K.' },
    { text: 'Ordered on Cash on Delivery, got it in 3 days. Great value — will be ordering again for sure.', name: 'Nikhil M.' },
    { text: 'Customer support on Whatspp helped me pick the right size within minutes. Loved the experience.', name: 'Fathima S.' },
    { text: 'Stylish, comfortable and well priced. My friends keep asking where I got it from.', name: 'Arjun P.' },
];
const FAQS = [
    { q: 'Is there a shipping fee?', a: 'No. Delivery charges are already included in the product price, so you pay nothing extra at checkout.' },
    { q: 'How long will it take to receive my order?', a: 'Orders are dispatched within 24–48 hours and usually reach you in 3–7 working days depending on your location.' },
    { q: 'How do I return a product?', a: 'Contact us on Whatsapp within 7 days of delivery with your order number and photos. We will arrange a pickup or replacement.' },
    { q: 'How long will it take to receive my refund?', a: 'Refunds are processed within 5–7 working days after the returned product reaches us.' },
];
const STORY = { title: 'Established in 2026', text: "We started with a simple goal: to create the things we couldn't find elsewhere. Today, we focus on functional design and premium quality, so you can focus on what matters most." };

const Bg = ({ image, className, children, as: Tag = 'div' }) => (
    <Tag className={`${className} o-bg`} style={image ? { '--bg': `url('${image}')` } : undefined}>
        {image && <img className="o-img" src={image} alt="" loading="lazy" />}
        {children}
    </Tag>
);

export default function Home() {
    const { site } = useStore();
    usePageMeta(`${site.name} — ${site.tagline}`, site.tagline);
    const { data, loading, error } = useApi((signal) => api.get('home', null, signal), []);
    const [heroI, setHeroI] = useSlider(data?.slides.length || 0, 5500);
    const [quoteI, setQuoteI] = useSlider(TESTIMONIALS.length, 7000);
    const [brandTab, setBrandTab] = useState(0);

    if (loading) return <div style={{ minHeight: '60vh' }} />;
    if (error) return <div className="o-wrap" style={{ padding: '64px 0' }}><p style={{ color: 'var(--o-mute)' }}>{error.message}</p></div>;

    const { slides, banner, halves, collections, feature, featured, new_arrivals: newArrivals, brands } = data;
    const activeBrand = brands[brandTab] || brands[0];

    return (
        <>
            {/* HERO SLIDER */}
            <section className="o-hero" data-hero>
                {slides.map((s, i) => (
                    <div key={i} className={`o-hero__slide o-bg ${i === heroI ? 'is-on' : ''}`} style={s.image ? { '--bg': `url('${s.image}')` } : undefined}>
                        {s.image && <img className="o-img" src={s.image} alt="" loading={i > 0 ? 'lazy' : undefined} />}
                        <div className="o-hero__in">
                            <h2>{s.title}</h2>
                            <p>{s.text}</p>
                            <SmartLink to={s.link} className="o-btn o-btn--light">{s.cta} <Chev /></SmartLink>
                        </div>
                    </div>
                ))}
                <div className="o-dots">
                    {slides.map((s, i) => (<button key={i} type="button" aria-label={`Slide ${i + 1}`} className={i === heroI ? 'is-on' : ''} onClick={() => setHeroI(i)} />))}
                </div>
            </section>

            <Marquee items={site.marquee} />

            {/* FEATURED PRODUCTS */}
            <section className="o-section">
                <div className="o-wrap">
                    <div className="o-head">
                        <h2>Featured Products</h2>
                        <Link to="/shop" className="o-btn" style={{ padding: '10px 18px', borderColor: '#d1d5db', borderRadius: '99px' }}>View All <Chev /></Link>
                    </div>
                    {featured.length === 0 ? (
                        <p style={{ color: 'var(--o-mute)' }}>No products yet. Add categories and products from the admin panel.</p>
                    ) : (
                        <div className="o-grid">{featured.map((p) => <ProductCard key={p.id} product={p} />)}</div>
                    )}
                </div>
            </section>

            {/* NEW ARRIVALS (new section) */}
            {newArrivals.length > 0 && (
                <section className="o-section o-section--tight">
                    <div className="o-wrap">
                        <div className="o-head">
                            <h2>New Arrivals</h2>
                            <Link to="/shop?sort=newest" className="o-btn" style={{ padding: '10px 18px', borderColor: '#d1d5db', borderRadius: '99px' }}>View All <Chev /></Link>
                        </div>
                        <div className="o-grid">{newArrivals.slice(0, 8).map((p) => <ProductCard key={p.id} product={p} />)}</div>
                    </div>
                </section>
            )}

            {/* BIG BANNER */}
            <Bg image={banner.image} className="o-banner" as="section">
                <div>
                    <h2>{banner.title}</h2>
                    <p>{banner.text}</p>
                    <SmartLink to={banner.link} className="o-btn o-btn--light">{banner.cta} <Chev /></SmartLink>
                </div>
            </Bg>

            {/* SPLIT PANELS */}
            <section className="o-split">
                {halves.map((hf, i) => (
                    <Bg key={i} image={hf.image} className={`o-half ${hf.class || ''}`}>
                        <div><h2>{hf.title}</h2><p>{hf.text}</p></div>
                    </Bg>
                ))}
            </section>

            {/* COLLECTIONS */}
            {collections.length > 0 && (
                <section className="o-section">
                    <div className="o-wrap">
                        <div className="o-center">
                            <h2>Shop Favorite Collections</h2>
                            <p>Find exactly what you're looking for with our curated collections, organized for easy browsing.</p>
                        </div>
                        <div className="o-collections">
                            {collections.map((c) => (
                                <Link key={c.id} to={`/shop?category=${encodeURIComponent(c.slug)}`} className="o-tile o-bg" style={c.image ? { '--bg': `url('${c.image}')` } : undefined}>
                                    {c.image && <img className="o-img" src={c.image} alt="" loading="lazy" />}
                                    <div><h3>{c.name}</h3><p>{c.count} {plural('product', c.count)} — tap to explore the collection.</p></div>
                                </Link>
                            ))}
                        </div>
                    </div>
                </section>
            )}

            {/* SHOP BY BRAND (new section) */}
            {brands.length > 0 && activeBrand && (
                <section className="o-section o-section--tight">
                    <div className="o-wrap">
                        <div className="o-center">
                            <h2>Shop by Brand</h2>
                            <p>Pick a brand to see its latest products.</p>
                        </div>
                        <div className="o-chips" style={{ marginBottom: 28 }} role="tablist" aria-label="Brands">
                            {brands.map((b, i) => (
                                <button
                                    key={b.id}
                                    type="button"
                                    role="tab"
                                    aria-selected={i === brandTab}
                                    onClick={() => setBrandTab(i)}
                                    className="o-chip"
                                    style={i === brandTab ? { background: '#111', color: '#fff', borderColor: '#111', cursor: 'pointer' } : { cursor: 'pointer' }}
                                >
                                    {b.name}
                                </button>
                            ))}
                        </div>
                        <div className="o-grid">{activeBrand.products.map((p) => <ProductCard key={p.id} product={p} />)}</div>
                        <div style={{ textAlign: 'center', marginTop: 28 }}>
                            <Link to={`/shop?brand[]=${encodeURIComponent(activeBrand.slug)}`} className="o-btn" style={{ padding: '10px 18px', borderColor: '#d1d5db', borderRadius: '99px' }}>
                                View all {activeBrand.name} products <Chev />
                            </Link>
                        </div>
                    </div>
                </section>
            )}

            {/* FEATURE SPLIT */}
            <section className="o-feature">
                <Bg image={feature.image} className="o-feature__img" />
                <div className="o-feature__txt">
                    <small>{feature.eyebrow}</small>
                    <h2>{limit(feature.title, 40)}</h2>
                    <p>{feature.text}</p>
                    <SmartLink to={feature.link} className="o-btn" style={{ borderColor: '#bbb' }}>{feature.cta} <Chev /></SmartLink>
                </div>
            </section>

            {/* TESTIMONIALS */}
            <section className="o-section">
                <div className="o-wrap">
                    <div className="o-quote" data-quotes>
                        {TESTIMONIALS.map((t, i) => (
                            <div key={i} className={`o-quote__slide ${i === quoteI ? 'is-on' : ''}`}>
                                <div className="o-stars">★★★★★</div>
                                <blockquote>{t.text}</blockquote>
                                <cite>— {t.name}</cite>
                            </div>
                        ))}
                        <div className="o-dots">
                            {TESTIMONIALS.map((t, i) => (<button key={i} type="button" aria-label={`Testimonial ${i + 1}`} className={i === quoteI ? 'is-on' : ''} onClick={() => setQuoteI(i)} />))}
                        </div>
                    </div>
                </div>
            </section>

            {/* FAQ */}
            <section className="o-section o-section--tight">
                <div className="o-wrap">
                    <div className="o-center"><h2>Frequently Asked</h2></div>
                    <div className="o-faq">
                        {FAQS.map((f, i) => (<details key={i}><summary>{f.q}</summary><p>{f.a}</p></details>))}
                    </div>
                </div>
            </section>

            {/* STORY */}
            <section className="o-section" style={{ background: '#fafafa' }}>
                <div className="o-wrap"><div className="o-story"><h2>{STORY.title}</h2><p>{STORY.text}</p></div></div>
            </section>
        </>
    );
}
