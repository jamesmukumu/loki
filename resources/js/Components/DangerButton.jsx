export default function DangerButton({
    type = 'submit',
    className = '',
    disabled,
    children,
    ...props
}) {
    return (
        <button {...props} type={type} className={'site-cta ' + className} disabled={disabled}>
            {children}
        </button>
    );
}
