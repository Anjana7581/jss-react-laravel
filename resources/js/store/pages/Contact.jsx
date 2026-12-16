
import { Link } from 'react-router-dom';
import { api } from '../lib/api';
import { useApi, usePageMeta } from '../lib/hooks';
import { useStore } from '../lib/StoreContext';
import { st } from '../lib/format';

const card = 'background:var(--paper); border:1px solid var(--rule); border-radius:16px; padding:22px; display:flex; gap:14px; align-items:flex-start;';
const hint = { color: 'var(--fg-soft)', fontSize: 13, marginTop: 4 };

export default function Contact() {
    const { site } = useStore();
    const { data: s } = useApi((signal) => api.get('contact', null, signal), []);

    usePageMeta(`Contact — ${s?.site_name || site.name || ''}`);

    if (!s) return <div style={{ minHeight: '50vh' }} />;

    const tel = (s.phone || '').replace(/[^\d+]/g, '');
    const wa = String(s.whatsapp || '').replace(/\D/g, '');

    const shippingFee = Number(s.shipping_fee || 0);
    const freeShippingMin = Number(s.free_shipping_min || 0);
    const codFee = Number(s.cod_confirmation_fee || 0);
    const onlineDiscount = Number(s.online_percent_label || 0);

    const shippingText = shippingFee === 0
        ? 'Free shipping on all orders.'
        : freeShippingMin > 0
            ? `Free shipping on orders above ₹${freeShippingMin}. Shipping fee ₹${shippingFee} otherwise.`
            : `Shipping fee ₹${shippingFee} applies to orders.`;

    const whatsappLink = (message) =>
        wa ? `https://wa.me/${wa}?text=${encodeURIComponent(message)}` : null;

    return (
        <>
            <section className="page-head">
                <div className="container">
                    <div className="crumbs">
                        <Link to="/">Home</Link>
                        <span className="sep">›</span>
                        <span>Contact</span>
                    </div>

                    <h1>Talk to {s.site_name}</h1>

                    <p>
                        Questions about a product, stock, colours or your order?
                        Message us on WhatsApp, call us, or visit the shop.
                        We reply during shop hours.
                    </p>
                </div>
            </section>

            <section>
                <div className="container">
                    <div className="contact-grid" style={{ display: 'block' }}>
                        <div
                            className="contact-info"
                            style={st('display:grid; grid-template-columns:repeat(auto-fit,minmax(300px,1fr)); gap:20px; width:100%; max-width:100%;')}
                        >
                            {s.phone && (
                                <div className="info-block" style={st(card)}>
                                    <div className="ic">☏</div>
                                    <div>
                                        <div className="label">CALL US</div>
                                        <div className="value" style={{ fontSize: 18, fontWeight: 700 }}>
                                            <a href={`tel:${tel}`}>{s.phone}</a>
                                        </div>
                                        <div style={hint}>Tap to call us during shop hours.</div>
                                        <a
                                            href={`tel:${tel}`}
                                            style={{ display: 'inline-block', marginTop: 10, fontWeight: 700 }}
                                        >
                                            Call Now →
                                        </a>
                                    </div>
                                </div>
                            )}

                            {wa && (
                                <div
                                    className="info-block"
                                    style={st(card.replace('var(--paper)', '#f0fdf4').replace('var(--rule)', '#bbf7d0'))}
                                >
                                    <div className="ic">💬</div>
                                    <div style={{ width: '100%' }}>
                                        <div className="label">WHATSAPP</div>
                                        <div className="value" style={{ fontSize: 18, fontWeight: 700 }}>
                                            +{wa}
                                        </div>
                                        <div style={hint}>Fastest reply for stock, price &amp; orders.</div>
                                        <a
                                            href={whatsappLink(`Hi ${s.site_name}, I have a question.`)}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            style={st('display:block; text-align:center; margin-top:12px; background:#25d366; color:#fff; padding:11px; border-radius:10px; font-weight:700; text-decoration:none;')}
                                        >
                                            Click here to Chat on WhatsApp →
                                        </a>
                                    </div>
                                </div>
                            )}

                            {s.email && (
                                <div className="info-block" style={st(card)}>
                                    <div className="ic">✉</div>
                                    <div>
                                        <div className="label">EMAIL US</div>
                                        <div className="value" style={{ wordBreak: 'break-all' }}>
                                            <a href={`mailto:${s.email}`}>{s.email}</a>
                                        </div>
                                        <div style={hint}>For bulk / wholesale enquiries.</div>
                                    </div>
                                </div>
                            )}

                            {s.instagram && (
                                <div className="info-block" style={st(card)}>
                                    <div className="ic">◎</div>
                                    <div>
                                        <div className="label">INSTAGRAM</div>
                                        <div className="value">
                                            <a href={s.instagram} target="_blank" rel="noopener noreferrer">
                                                {s.instagram_handle || 'Visit our Instagram'}
                                            </a>
                                        </div>
                                        <div style={hint}>Follow for new arrivals &amp; offers.</div>
                                        <a
                                            href={s.instagram}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            style={{ display: 'inline-block', marginTop: 10, fontWeight: 700 }}
                                        >
                                            Follow on Instagram →
                                        </a>
                                    </div>
                                </div>
                            )}

                            {(s.location || s.address) && (
                                <div className="info-block" style={st(card)}>
                                    <div className="ic">⌖</div>
                                    <div>
                                        <div className="label">VISIT OUR SHOP</div>
                                        <div className="value" style={{ whiteSpace: 'pre-line' }}>
                                            {s.location || s.address}
                                        </div>
                                        <div style={hint}>Visit in person, see products before you buy.</div>
                                    </div>
                                </div>
                            )}

                            {s.shop_hours && (
                                <div className="info-block" style={st(card)}>
                                    <div className="ic">⏱</div>
                                    <div>
                                        <div className="label">SHOP HOURS</div>
                                        <div className="value" style={{ fontWeight: 700 }}>
                                            {s.shop_hours}
                                        </div>
                                        <div style={hint}>We reply fastest during shop hours.</div>
                                        <span
                                            style={st('display:inline-block; margin-top:10px; background:#fef3c7; color:#92400e; padding:6px 12px; border-radius:999px; font-size:13px; font-weight:700;')}
                                        >
                                            Shop Hours • {s.shop_hours}
                                        </span>
                                    </div>
                                </div>
                            )}
                        </div>

                        {wa && (
                            <div
                                style={st('background:#111827; color:#fff; border-radius:18px; padding:28px; margin-top:20px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:16px;')}
                            >
                                <div>
                                    <h2 style={{ margin: '0 0 6px', fontSize: 24, color: '#fff' }}>
                                        Still confused? Talk to us on WhatsApp
                                    </h2>
                                    <p style={{ margin: 0, color: '#d1d5db' }}>
                                        Send product name / photo, we will reply with price &amp; stock.
                                    </p>
                                </div>

                                <a
                                    href={whatsappLink(`Hi ${s.site_name}, I want to enquire about a product.`)}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    style={st('background:#25d366; color:#fff; padding:13px 20px; border-radius:12px; font-weight:700; text-decoration:none; white-space:nowrap;')}
                                >
                                    Chat on WA →
                                </a>
                            </div>
                        )}
                    </div>
                </div>
            </section>

            <section className="section" style={{ background: 'var(--bg)' }}>
                <div className="container">
                    <div className="section-head">
                        <h2>How to order</h2>
                    </div>

                    <div
                        style={{
                            display: 'grid',
                            gridTemplateColumns: 'repeat(auto-fit, minmax(240px, 1fr))',
                            gap: 'var(--s5)'
                        }}
                    >
                        {[
                            [
                                '1. Choose your products',
                                'Browse the shop, pick a colour or option and add items to your cart.'
                            ],
                            [
                                '2. Enter delivery details',
                                `Checkout with your address and phone number. ${shippingText} You get ${onlineDiscount}% off when you pay online.`
                            ],
                            [
                                '3. We confirm and deliver',
                                `We confirm your order by phone or WhatsApp. Cash on Delivery requires a ₹${codFee} non-refundable confirmation fee. The remaining balance is paid when your order arrives.`
                            ]
                        ].map(([h, t]) => (
                            <article
                                key={h}
                                style={{
                                    background: 'var(--paper)',
                                    border: '1px solid var(--rule)',
                                    borderRadius: 'var(--r)',
                                    padding: 'var(--s5)'
                                }}
                            >
                                <h3 style={{ fontSize: 'var(--text-md)', marginBottom: 'var(--s2)' }}>
                                    {h}
                                </h3>
                                <p
                                    style={{
                                        color: 'var(--fg-soft)',
                                        fontSize: 'var(--text-sm)',
                                        lineHeight: 1.6
                                    }}
                                >
                                    {t}
                                </p>
                            </article>
                        ))}
                    </div>
                </div>
            </section>
        </>
    );
}
