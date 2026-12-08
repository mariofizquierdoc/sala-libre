import type { ImgHTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

/** The organization's shield (isotipo). Size it with className, e.g. "size-8". */
export default function AppLogoIcon({
    className,
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            src="/images/isotipo.webp"
            alt=""
            {...props}
            className={cn('object-contain', className)}
        />
    );
}
