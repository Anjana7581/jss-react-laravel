import { useEffect, useState } from 'react';
import { api } from '../../lib/api';
import { useApi, usePageMeta } from '../../lib/hooks';
import { useStore } from '../../lib/StoreContext';
import AccountLayout from './AccountLayout';

const blank = (name = '') => ({ name, phone: '', address: '', post_name: '', city: '', pincode: '', state: 'Kerala', label: 'Home', is_default: false });

function AddressForm({ value, onChange, idp, submitLabel, onSubmit, small }) {
    const set = (k) => (e) => onChange({ ...value, [k]: e.target.value });
    return (
        <form onSubmit={onSubmit}>
            <div className="acct-grid">
                <div className="field"><label htmlFor={`${idp}name`}>Full Name</label><input id={`${idp}name`} value={value.name} onChange={set('name')} required /></div>
                <div className="field"><label htmlFor={`${idp}phone`}>Phone / WhatsApp</label><input id={`${idp}phone`} value={value.phone} onChange={set('phone')} placeholder="10 digit mobile number" required /></div>
                <div className="field full"><label htmlFor={`${idp}address`}>Full Address</label><textarea id={`${idp}address`} rows={3} value={value.address} onChange={set('address')} placeholder="House / building, street, landmark" required /></div>
                <div className="field"><label htmlFor={`${idp}post`}>Post Name (Post Office)</label><input id={`${idp}post`} value={value.post_name} onChange={set('post_name')} placeholder="e.g. Thenhippalam" required /></div>
                <div className="field"><label htmlFor={`${idp}city`}>City / town</label><input id={`${idp}city`} value={value.city} onChange={set('city')} required /></div>
                <div className="field"><label htmlFor={`${idp}pin`}>Pincode</label><input id={`${idp}pin`} value={value.pincode} onChange={set('pincode')} required /></div>
                <div className="field"><label htmlFor={`${idp}state`}>State</label><input id={`${idp}state`} value={value.state} onChange={set('state')} required /></div>
                <div className="field"><label htmlFor={`${idp}label`}>Address Label</label><input id={`${idp}label`} value={value.label} onChange={set('label')} required /></div>
            </div>
            {!small && (
                <label className="check"><input type="checkbox" checked={!!value.is_default} onChange={(e) => onChange({ ...value, is_default: e.target.checked })} /> Set as default address</label>
            )}
            <div style={{ marginTop: small ? 16 : 18 }}><button type="submit" className={`a-btn ${small ? 'a-btn--sm' : ''}`}>{submitLabel}</button></div>
        </form>
    );
}

export default function Addresses() {
    const { site, user, toast } = useStore();
    usePageMeta(`My Account · ${site.name}`);
    const { data, loading, setData } = useApi((signal) => api.get('account/addresses', null, signal), [user?.id]);
    const addresses = data?.addresses || [];

    const [open, setOpen] = useState(false);
    const [form, setForm] = useState(blank(user?.name));
    const [errors, setErrors] = useState(null);
    const [editing, setEditing] = useState(null); // address id
    const [editForm, setEditForm] = useState(null);

    // open by default when the customer has no address yet
    useEffect(() => { if (data && data.addresses.length === 0) { setOpen(true); setForm((f) => ({ ...f, is_default: true })); } }, [data]);

    const done = (res) => { setData({ addresses: res.addresses }); toast(res.message); };

    const create = async (e) => {
        e.preventDefault(); setErrors(null);
        try { done(await api.post('account/addresses', form)); setForm(blank(user?.name)); setOpen(false); } catch (ex) { setErrors(ex); }
    };
    const update = async (e) => {
        e.preventDefault(); setErrors(null);
        try { done(await api.patch(`account/addresses/${editing}`, editForm)); setEditing(null); } catch (ex) { setErrors(ex); }
    };
    const makeDefault = async (id) => { try { done(await api.patch(`account/addresses/${id}/default`)); } catch (ex) { toast(ex.message); } };
    const remove = async (id) => {
        if (!window.confirm('Are you sure you want to delete this address?')) return;
        try { done(await api.delete(`account/addresses/${id}`)); } catch (ex) { toast(ex.message); }
    };

    return (
        <AccountLayout title="My Addresses" subtitle="Manage your delivery addresses.">
            {loading && !data ? <div style={{ minHeight: 300 }} /> : (
                <>
                    {errors && <div className="a-alert"><ul>{errors.all().map((m, i) => <li key={i}>{m}</li>)}</ul></div>}

                    <details className="add-new" open={open} onToggle={(e) => setOpen(e.currentTarget.open)}>
                        <summary><span className="a-btn">+ Add New Address</span></summary>
                        <div className="acct-card" style={{ marginTop: 16 }}>
                            <h2>{addresses.length === 0 ? 'Add Your Delivery Address' : 'Add New Address'}</h2>
                            {addresses.length === 0 && <p className="muted" style={{ marginBottom: 16 }}>Add it once here — it will show automatically at checkout. No need to type it again.</p>}
                            <AddressForm value={form} onChange={setForm} idp="new_" submitLabel="Save Address" onSubmit={create} />
                        </div>
                    </details>

                    {addresses.length > 0 && (
                        <div className="addr-grid" style={{ marginTop: 20 }}>
                            {addresses.map((a) => (
                                <div className={`addr-card ${a.is_default ? 'is-default' : ''}`} key={a.id}>
                                    <div className="addr-card__top"><h3>{a.label}</h3>{a.is_default && <span className="badge badge-default">Default</span>}</div>
                                    <p><strong>{a.name}</strong></p>
                                    <p className="muted">{a.phone}</p>
                                    <p>{a.address}, {a.post_name ? `${a.post_name}, ` : ''}{a.city}, {a.state} - {a.pincode}</p>

                                    <div className="addr-actions">
                                        {!a.is_default && <button type="button" className="a-btn a-btn--ghost a-btn--sm" onClick={() => makeDefault(a.id)}>Set as Default</button>}
                                        <button type="button" className="a-btn a-btn--danger a-btn--sm" onClick={() => remove(a.id)}>Delete</button>
                                    </div>

                                    <details className="addr-edit" open={editing === a.id} onToggle={(e) => {
                                        if (e.currentTarget.open) { setEditing(a.id); setEditForm({ ...a }); } else if (editing === a.id) setEditing(null);
                                    }}>
                                        <summary>Edit address</summary>
                                        {editing === a.id && editForm && (
                                            <AddressForm value={editForm} onChange={setEditForm} idp={`e${a.id}_`} submitLabel="Update Address" onSubmit={update} small />
                                        )}
                                    </details>
                                </div>
                            ))}
                        </div>
                    )}
                </>
            )}
        </AccountLayout>
    );
}
