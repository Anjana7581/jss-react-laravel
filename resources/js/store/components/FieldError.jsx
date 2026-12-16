export default function FieldError({ error, field, style }) {
    const msg = error?.first ? error.first(field) : null;
    if (!msg) return null;
    return <small style={{ color: '#B91C1C', fontSize: '13px', ...style }}>{msg}</small>;
}
