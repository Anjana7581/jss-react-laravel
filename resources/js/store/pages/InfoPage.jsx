import { Link, useParams } from 'react-router-dom';
import { api } from '../lib/api';
import { useApi, usePageMeta } from '../lib/hooks';
import NotFound from './NotFound';

export default function InfoPage() {
    const { slug } = useParams();
    const { data, error } = useApi((signal) => api.get(`pages/${encodeURIComponent(slug)}`, null, signal), [slug]);
    usePageMeta(data ? `${data.title} — ${data.site_name}` : undefined);

    if (error) return <NotFound />;
    if (!data) return <div style={{ minHeight: '50vh' }} />;

    return (
        <>
            <section className="page-head" style={{ paddingTop: 48, paddingBottom: 24 }}>
                <div className="container">
                    <div className="crumbs"><Link to="/">Home</Link> <span className="sep">›</span> <span>{data.title}</span></div>
                    <h1>{data.title}</h1>
                    <p style={{ maxWidth: 640 }}>{data.site_name} — {data.title}. Please read carefully.</p>
                </div>
            </section>

            <section style={{ paddingTop: 56, paddingBottom: 80 }}>
                <div className="container">
                    <div style={{ maxWidth: 760, margin: '0 auto', background: 'var(--paper)', border: '1px solid var(--rule)', borderRadius: 'var(--r)', padding: '48px 32px', minHeight: 320 }}>
                        {data.paragraphs.length ? data.paragraphs.map((p, i) => (
                            <p key={i} style={{ fontSize: 'var(--text-base)', lineHeight: 1.7, color: 'var(--fg)', margin: '0 0 16px 0' }}>{p}</p>
                        )) : <p style={{ fontSize: 'var(--text-base)', lineHeight: 1.7 }}>Content coming soon. Please contact us.</p>}

                        <div style={{ marginTop: 36, paddingTop: 24, borderTop: '1px solid var(--rule)', display: 'flex', gap: 12, flexWrap: 'wrap' }}>
                            <Link to="/shop" className="btn btn--indigo">Continue Shopping</Link>
                            <Link to="/contact" className="btn">Contact Us</Link>
                        </div>
                    </div>
                </div>
            </section>
        </>
    );
}
