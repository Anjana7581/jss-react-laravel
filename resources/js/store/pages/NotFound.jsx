import { Link } from 'react-router-dom';
import { usePageMeta } from '../lib/hooks';

export default function NotFound() {
    usePageMeta('Page not found');
    return (
        <section className="o-pagehead">
            <div className="o-wrap">
                <h1>Page not found</h1>
                <p style={{ margin: '16px 0 24px', color: 'var(--o-mute)' }}>The page you are looking for does not exist or has moved.</p>
                <Link to="/shop" className="o-btn o-btn--solid">Continue shopping</Link>
            </div>
        </section>
    );
}
