/** − 1 + control (class names come from styles.css / orbit.css) */
export default function Qty({ value, onChange, min = 1, max = 99, inputName }) {
    const set = (n) => onChange(Math.min(max, Math.max(min, n)));
    return (
        <div className="qty">
            <button type="button" onClick={() => set((parseInt(value, 10) || 1) - 1)} aria-label="Decrease">−</button>
            <input
                type="text"
                name={inputName}
                value={value}
                inputMode="numeric"
                aria-label="Quantity"
                onChange={(e) => {
                    const v = e.target.value.replace(/\D/g, '');
                    onChange(v === '' ? '' : Math.min(max, parseInt(v, 10)));
                }}
                onBlur={() => set(parseInt(value, 10) || min)}
            />
            <button type="button" onClick={() => set((parseInt(value, 10) || 1) + 1)} aria-label="Increase">+</button>
        </div>
    );
}
