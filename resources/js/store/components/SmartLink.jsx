import { Link } from 'react-router-dom';

/** Internal path -> React Router link (no page reload). Full URL / admin path -> normal <a>. */
export default function SmartLink({ to, href, children, ...rest }) {
    const target = to ?? href ?? '#';
    const external = /^(https?:)?\/\//i.test(target) || target.startsWith('mailto:') || target.startsWith('tel:');
    if (external) {
        return (
            <a href={target} {...rest}>
                {children}
            </a>
        );
    }
    return (
        <Link to={target} {...rest}>
            {children}
        </Link>
    );
}
