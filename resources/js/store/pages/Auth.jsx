
import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom';
import { api } from '../lib/api';
import { usePageMeta } from '../lib/hooks';
import { useStore } from '../lib/StoreContext';

function Errors({ error }) {
    if (!error) return null;

    return (
        <div className="o-alert">
            <ul>
                {error.all().map((m, i) => (
                    <li key={i}>{m}</li>
                ))}
            </ul>
        </div>
    );
}

/**
 * Reusable password input with eye icon toggle.
 * Each password field has its own independent visibility state.
 */
function PasswordField({
    id,
    label,
    value,
    onChange,
    placeholder,
    required = true,
    autoFocus = false,
    autoComplete = 'new-password',
}) {
    const [show, setShow] = useState(false);

    return (
        <div className="o-field">
            <label htmlFor={id}>{label}</label>

            <div style={{ position: 'relative', width: '100%' }}>
                <input
                    type={show ? 'text' : 'password'}
                    id={id}
                    value={value}
                    onChange={onChange}
                    placeholder={placeholder}
                    required={required}
                    autoFocus={autoFocus}
                    autoComplete={autoComplete}
                    style={{
                        width: '100%',
                        paddingRight: '45px',
                    }}
                />

                <button
                    type="button"
                    onClick={() => setShow((prev) => !prev)}
                    aria-label={show ? 'Hide password' : 'Show password'}
                    aria-pressed={show}
                    title={show ? 'Hide password' : 'Show password'}
                    style={{
                        position: 'absolute',
                        right: '12px',
                        top: '50%',
                        transform: 'translateY(-50%)',
                        border: 'none',
                        background: 'transparent',
                        padding: '5px',
                        cursor: 'pointer',
                        color: '#64748b',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                    }}
                >
                    {show ? (
                        // Eye-off icon
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            width="20"
                            height="20"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M3 3l18 18" />
                            <path d="M10.58 10.59a2 2 0 002.83 2.83" />
                            <path d="M9.88 5.09A10.8 10.8 0 0112 4.75c5.5 0 9.5 7.25 9.5 7.25a16.5 16.5 0 01-3.05 3.75" />
                            <path d="M6.61 6.61C4.13 8.25 2.5 12 2.5 12s4 7.25 9.5 7.25a10.8 10.8 0 004.1-.8" />
                        </svg>
                    ) : (
                        // Eye icon
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            width="20"
                            height="20"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M2.5 12s4-7.25 9.5-7.25 9.5 7.25 9.5 7.25-4 7.25-9.5 7.25S2.5 12 2.5 12z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                    )}
                </button>
            </div>
        </div>
    );
}

/** Already signed in -> leave the auth pages */
function useGuestOnly() {
    const { user } = useStore();
    const navigate = useNavigate();

    useEffect(() => {
        if (!user) return;

        if (user.is_admin) {
            window.location.href = '/dashboard';
        } else {
            navigate('/', { replace: true });
        }
    }, [user, navigate]);
}

export function SignIn() {
    const { site, applyBootstrap } = useStore();
    const navigate = useNavigate();

    usePageMeta(`Sign in — ${site.name}`);
    useGuestOnly();

    const [f, setF] = useState({
        email: '',
        password: '',
        remember: false,
    });

    const [error, setError] = useState(null);
    const [busy, setBusy] = useState(false);

    const submit = async (e) => {
        e.preventDefault();
        setBusy(true);
        setError(null);

        try {
            const res = await api.post('signin', {
                ...f,
                remember: f.remember,
            });

            applyBootstrap(res);

            const to = res.intended && !res.intended.startsWith('/admin')
                ? res.intended
                : '/';

            navigate(to, { replace: true });
        } catch (ex) {
            setError(ex);
        } finally {
            setBusy(false);
        }
    };

    return (
        <div className="o-auth">
            <h1>Sign in</h1>
            <p className="sub">
                Welcome back. Enter your email and password.
            </p>

            <Errors error={error} />

            <form onSubmit={submit}>
                <div className="o-field">
                    <label htmlFor="email">Email</label>
                    <input
                        type="email"
                        id="email"
                        value={f.email}
                        onChange={(e) => setF({ ...f, email: e.target.value })}
                        placeholder="you@example.com"
                        required
                        autoFocus
                        autoComplete="email"
                    />
                </div>

                <PasswordField
                    id="password"
                    label="Password"
                    value={f.password}
                    onChange={(e) => setF({ ...f, password: e.target.value })}
                    placeholder="Enter your password"
                    autoComplete="current-password"
                />

                <label className="o-auth__check">
                    <input
                        type="checkbox"
                        checked={f.remember}
                        onChange={(e) => setF({ ...f, remember: e.target.checked })}
                    />
                    Keep me signed in
                </label>

                <button
                    type="submit"
                    className="o-btn o-btn--solid o-btn--block"
                    disabled={busy}
                >
                    {busy ? 'Signing in…' : 'Sign in'}
                </button>
            </form>

            <p className="o-auth__alt">
                <Link to="/forgot-password">Forgot your password?</Link>
            </p>

            <p className="o-auth__alt">
                New here? <Link to="/signup">Create an account</Link>
            </p>
        </div>
    );
}

export function SignUp() {
    const { site, applyBootstrap, toast } = useStore();
    const navigate = useNavigate();

    usePageMeta(`Create account — ${site.name}`);
    useGuestOnly();

    const [f, setF] = useState({
        fname: '',
        lname: '',
        email: '',
        password: '',
        password_confirmation: '',
        terms: false,
    });

    const [error, setError] = useState(null);
    const [busy, setBusy] = useState(false);

    const set = (k) => (e) => setF({ ...f, [k]: e.target.value });

    const submit = async (e) => {
        e.preventDefault();
        setBusy(true);
        setError(null);

        try {
            applyBootstrap(await api.post('signup', f));
            toast('Welcome! Your account is ready.');
            navigate('/', { replace: true });
        } catch (ex) {
            setError(ex);
        } finally {
            setBusy(false);
        }
    };

    return (
        <div className="o-auth">
            <h1>Create account</h1>
            <p className="sub">
                Save your favourites and track your orders.
            </p>

            <Errors error={error} />

            <form onSubmit={submit}>
                <div className="o-auth__row">
                    <div className="o-field">
                        <label htmlFor="fname">First name</label>
                        <input
                            type="text"
                            id="fname"
                            value={f.fname}
                            onChange={set('fname')}
                            required
                            autoComplete="given-name"
                        />
                    </div>

                    <div className="o-field">
                        <label htmlFor="lname">Last name</label>
                        <input
                            type="text"
                            id="lname"
                            value={f.lname}
                            onChange={set('lname')}
                            required
                            autoComplete="family-name"
                        />
                    </div>
                </div>

                <div className="o-field">
                    <label htmlFor="email">Email</label>
                    <input
                        type="email"
                        id="email"
                        value={f.email}
                        onChange={set('email')}
                        required
                        autoComplete="email"
                    />
                </div>

                <PasswordField
                    id="password"
                    label="Password"
                    value={f.password}
                    onChange={set('password')}
                    placeholder="At least 8 characters"
                    autoComplete="new-password"
                />

                <PasswordField
                    id="password_confirmation"
                    label="Confirm password"
                    value={f.password_confirmation}
                    onChange={set('password_confirmation')}
                    autoComplete="new-password"
                />

                <label className="o-auth__check">
                    <input
                        type="checkbox"
                        checked={f.terms}
                        onChange={(e) => setF({ ...f, terms: e.target.checked })}
                        required
                    />
                    I agree to the{' '}
                    <Link to="/page/terms" target="_blank">
                        Terms &amp; Conditions
                    </Link>
                </label>

                <button
                    type="submit"
                    className="o-btn o-btn--solid o-btn--block"
                    disabled={busy}
                >
                    {busy ? 'Creating…' : 'Create account'}
                </button>
            </form>

            <p className="o-auth__alt">
                Already have an account? <Link to="/signin">Sign in</Link>
            </p>
        </div>
    );
}

export function ForgotPassword() {
    const { site } = useStore();

    usePageMeta(`Forgot password — ${site.name}`);
    useGuestOnly();

    const [email, setEmail] = useState('');
    const [error, setError] = useState(null);
    const [done, setDone] = useState('');
    const [busy, setBusy] = useState(false);

    const submit = async (e) => {
        e.preventDefault();
        setBusy(true);
        setError(null);

        try {
            setDone((await api.post('forgot-password', { email })).message);
        } catch (ex) {
            setError(ex);
        } finally {
            setBusy(false);
        }
    };

    return (
        <div className="o-auth">
            <h1>Forgot password</h1>
            <p className="sub">
                Enter your email and we will send you a link to choose a new password.
            </p>

            <Errors error={error} />

            {done ? (
                <div
                    className="o-alert"
                    style={{
                        background: '#ecfdf5',
                        color: '#047857',
                        borderColor: '#a7f3d0',
                    }}
                >
                    {done}
                </div>
            ) : (
                <form onSubmit={submit}>
                    <div className="o-field">
                        <label htmlFor="email">Email</label>
                        <input
                            type="email"
                            id="email"
                            value={email}
                            onChange={(e) => setEmail(e.target.value)}
                            placeholder="you@example.com"
                            required
                            autoFocus
                            autoComplete="email"
                        />
                    </div>

                    <button
                        type="submit"
                        className="o-btn o-btn--solid o-btn--block"
                        disabled={busy}
                    >
                        {busy ? 'Sending…' : 'Send reset link'}
                    </button>
                </form>
            )}

            <p className="o-auth__alt">
                <Link to="/signin">← Back to sign in</Link>
            </p>
        </div>
    );
}

export function ResetPassword() {
    const { token } = useParams();
    const [sp] = useSearchParams();

    const { site, toast } = useStore();
    const navigate = useNavigate();

    usePageMeta(`Reset password — ${site.name}`);
    useGuestOnly();

    const [f, setF] = useState({
        email: sp.get('email') || '',
        password: '',
        password_confirmation: '',
    });

    const [error, setError] = useState(null);
    const [busy, setBusy] = useState(false);

    const submit = async (e) => {
        e.preventDefault();
        setBusy(true);
        setError(null);

        try {
            const res = await api.post('reset-password', {
                ...f,
                token,
            });

            toast(res.message);
            navigate('/signin', { replace: true });
        } catch (ex) {
            setError(ex);
        } finally {
            setBusy(false);
        }
    };

    return (
        <div className="o-auth">
            <h1>Choose a new password</h1>
            <p className="sub">
                Enter a new password for your account.
            </p>

            <Errors error={error} />

            <form onSubmit={submit}>
                <div className="o-field">
                    <label htmlFor="email">Email</label>
                    <input
                        type="email"
                        id="email"
                        value={f.email}
                        onChange={(e) => setF({ ...f, email: e.target.value })}
                        required
                        autoComplete="email"
                    />
                </div>

                <PasswordField
                    id="password"
                    label="New password"
                    value={f.password}
                    onChange={(e) => setF({ ...f, password: e.target.value })}
                    placeholder="At least 8 characters"
                    autoFocus
                    autoComplete="new-password"
                />

                <PasswordField
                    id="password_confirmation"
                    label="Confirm new password"
                    value={f.password_confirmation}
                    onChange={(e) => setF({
                        ...f,
                        password_confirmation: e.target.value,
                    })}
                    autoComplete="new-password"
                />

                <button
                    type="submit"
                    className="o-btn o-btn--solid o-btn--block"
                    disabled={busy}
                >
                    {busy ? 'Saving…' : 'Change password'}
                </button>
            </form>

            <p className="o-auth__alt">
                <Link to="/signin">← Back to sign in</Link>
            </p>
        </div>
    );
}
