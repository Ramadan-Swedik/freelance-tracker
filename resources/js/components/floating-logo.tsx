import { useRef } from 'react';
import type { PointerEvent } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { cn } from '@/lib/utils';

const MAX_TILT_DEG = 14;

/** The brand mark floating in place; with a mouse it tilts towards the pointer. */
export function FloatingLogo({ className }: { className?: string }) {
    const ref = useRef<HTMLDivElement>(null);

    function tilt(event: PointerEvent<HTMLDivElement>) {
        const el = ref.current;

        if (!el || event.pointerType !== 'mouse') {
            return;
        }

        const box = el.getBoundingClientRect();
        const x = (event.clientX - box.left) / box.width - 0.5;
        const y = (event.clientY - box.top) / box.height - 0.5;

        el.style.setProperty(
            '--tilt-x',
            `${(-y * MAX_TILT_DEG).toFixed(2)}deg`,
        );
        el.style.setProperty('--tilt-y', `${(x * MAX_TILT_DEG).toFixed(2)}deg`);
    }

    function reset() {
        ref.current?.style.setProperty('--tilt-x', '0deg');
        ref.current?.style.setProperty('--tilt-y', '0deg');
    }

    return (
        <div
            ref={ref}
            className={cn('floating-logo', className)}
            onPointerMove={tilt}
            onPointerLeave={reset}
        >
            <div className="floating-logo-bob">
                <div className="floating-logo-tilt">
                    <AppLogoIcon className="h-auto w-full select-none" />
                </div>
            </div>
            <div className="floating-logo-glow" aria-hidden="true" />
        </div>
    );
}
