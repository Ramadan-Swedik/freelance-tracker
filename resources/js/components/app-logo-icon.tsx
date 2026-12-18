import type { ImgHTMLAttributes } from 'react';
import logoMark from '../../images/logo-mark.webp';

/**
 * The "F" brand mark. Decorative by default: put the app name in text next to it.
 */
export default function AppLogoIcon({
    alt = '',
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return <img src={logoMark} alt={alt} draggable={false} {...props} />;
}
