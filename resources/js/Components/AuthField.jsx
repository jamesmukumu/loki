import { useState } from 'react';

export default function AuthField({ label, id, error, type = 'text', ...props }) {
    const [visible, setVisible] = useState(false);
    const password = type === 'password';
    return <div className="auth-field"><label htmlFor={id}>{label}</label><div className="auth-input-wrap"><input {...props} id={id} name={props.name || id} type={password && visible ? 'text' : type} className={password ? 'has-toggle' : ''} aria-invalid={Boolean(error)} aria-describedby={error ? id + '-error' : undefined} />{password && <button type="button" className="password-toggle" aria-label={visible ? 'Hide password' : 'Show password'} aria-pressed={visible} onClick={() => setVisible(!visible)}><i className={visible ? 'pi pi-eye-slash' : 'pi pi-eye'} aria-hidden="true" /></button>}</div>{error && <p className="field-error" id={id + '-error'}>{error}</p>}</div>;
}
