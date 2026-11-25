import { ImgHTMLAttributes } from 'react';

export default function AppLogoIcon({
    alt = 'E-Commerce SOFS logo',
    className = '',
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            {...props}
            src="/e-csofs-logo.png"
            alt={alt}
            className={`aspect-square rounded-full object-cover ${className}`}
        />
    );
}
