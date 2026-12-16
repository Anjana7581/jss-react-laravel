// Scrolling text strip (was <x-store.marquee>)
const STYLES = {
    top: { wrap: 'background:#fff;color:#000;padding:8px 0;font-size:12px;letter-spacing:1.5px;font-weight:600;text-transform:uppercase;', speed: '18s', dir: 'normal' },
    mid: { wrap: 'background:#fff;color:#111;border-top:1px solid #e5e7eb;border-bottom:1px solid #e5e7eb;padding:16px 0;font-size:20px;letter-spacing:0.5px;font-weight:700;text-transform:uppercase;', speed: '28s', dir: 'reverse' },
    bottom: { wrap: 'background:linear-gradient(90deg,#111827,#7c3aed,#db2777);color:#fff;padding:14px 0;font-size:15px;letter-spacing:1px;font-weight:700;text-transform:uppercase;', speed: '22s', dir: 'normal' },
};

import { st } from '../lib/format';

export default function Marquee({ items = [], variant = 'top' }) {
    const list = items.filter(Boolean);
    const base = list.length ? list : ['FREE SHIPPING ON ALL ORDERS'];
    const loop = [...base, ...base];
    const s = STYLES[variant] || STYLES.top;

    return (
        <div style={{ overflow: 'hidden', whiteSpace: 'nowrap', ...st(s.wrap) }}>
            <div
                style={{
                    display: 'inline-flex',
                    animation: `marquee-${variant} ${s.speed} linear infinite`,
                    animationDirection: s.dir,
                    willChange: 'transform',
                }}
            >
                {loop.map((item, i) => (
                    <span key={i} style={{ padding: '0 28px', whiteSpace: 'nowrap' }}>
                        {item}{' '}
                    </span>
                ))}
            </div>
            <style>{`
                @keyframes marquee-top { from { transform:translateX(0); } to { transform:translateX(-50%); } }
                @keyframes marquee-mid { from { transform:translateX(0); } to { transform:translateX(-50%); } }
                @keyframes marquee-bottom { from { transform:translateX(0); } to { transform:translateX(-50%); } }
            `}</style>
        </div>
    );
}
