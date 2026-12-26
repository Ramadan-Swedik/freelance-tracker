import { cn } from '@/lib/utils';

/**
 * Galaxy behind the home page, the sign-in pages and the app. Purely decorative; styles
 * live in app.css. `still` stops all movement and keeps it in place while the page scrolls.
 */
export function GalaxyBackground({
    still = false,
    className,
}: {
    still?: boolean;
    className?: string;
}) {
    return (
        <span
            className={cn('galaxy', still && 'galaxy-still fixed', className)}
            aria-hidden="true"
        >
            <span className="galaxy-spin">
                <span className="galaxy-band" />
                <span className="galaxy-stars-far" />
                <span className="galaxy-stars" />
            </span>
            <span className="galaxy-nebula galaxy-nebula-sky" />
            <span className="galaxy-nebula galaxy-nebula-indigo" />
            <span className="galaxy-nebula galaxy-nebula-violet" />
            <span className="galaxy-nebula galaxy-nebula-purple" />
        </span>
    );
}
