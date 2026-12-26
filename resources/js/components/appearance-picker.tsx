import type { LucideIcon } from 'lucide-react';
import { Monitor, Moon, Sun } from 'lucide-react';
import type { Appearance } from '@/hooks/use-appearance';
import { useAppearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';

const OPTIONS: {
    value: Appearance;
    icon: LucideIcon;
    label: string;
    description: string;
}[] = [
    {
        value: 'light',
        icon: Sun,
        label: 'Light',
        description: 'Always light',
    },
    { value: 'dark', icon: Moon, label: 'Dark', description: 'Always dark' },
    {
        value: 'system',
        icon: Monitor,
        label: 'System',
        description: 'Matches device',
    },
];

/** Light, Dark or System, each with a small picture of the app in that theme. */
export default function AppearancePicker() {
    const { appearance, updateAppearance } = useAppearance();

    return (
        <fieldset>
            <legend className="sr-only">Theme</legend>
            <div className="grid gap-4 sm:grid-cols-3">
                {OPTIONS.map(({ value, icon: Icon, label, description }) => (
                    <label
                        key={value}
                        className="cursor-pointer overflow-hidden rounded-xl border bg-card text-card-foreground transition-colors hover:border-ring has-checked:border-ring has-checked:ring-1 has-checked:ring-ring has-focus-visible:ring-3 has-focus-visible:ring-ring/50"
                    >
                        <Preview theme={value} />
                        <span className="flex items-center gap-3 border-t p-3">
                            <Icon
                                aria-hidden="true"
                                className="size-4 shrink-0"
                            />
                            <span className="grid flex-1 text-sm">
                                <span className="font-medium">{label}</span>
                                <span className="text-xs text-muted-foreground">
                                    {description}
                                </span>
                            </span>
                            <input
                                type="radio"
                                name="appearance"
                                value={value}
                                checked={appearance === value}
                                onChange={() => updateAppearance(value)}
                                className="size-4 shrink-0 accent-primary outline-none"
                            />
                        </span>
                    </label>
                ))}
            </div>
        </fieldset>
    );
}

function Preview({ theme }: { theme: Appearance }) {
    return (
        <span aria-hidden="true" className="flex h-28">
            {theme !== 'dark' && <MiniApp theme="light" />}
            {theme !== 'light' && <MiniApp theme="dark" />}
        </span>
    );
}

/**
 * The `light` or `dark` class sets the theme's colours for this picture only. They are read as
 * `bg-(--card)`, because `bg-card` keeps the colour of the page around it.
 */
function MiniApp({ theme }: { theme: 'light' | 'dark' }) {
    return (
        <span className={cn(theme, 'flex min-w-0 flex-1 bg-(--background)')}>
            <span className="flex w-1/4 flex-col gap-1.5 border-r border-(--border) bg-(--sidebar) p-2">
                <span className="h-1.5 rounded-full bg-(--primary)" />
                <span className="h-1.5 rounded-full bg-(--border)" />
                <span className="h-1.5 rounded-full bg-(--border)" />
            </span>
            <span className="flex flex-1 flex-col gap-2 p-2">
                <span className="h-2 w-1/2 rounded-full bg-(--heading)" />
                <span className="flex flex-1 flex-col justify-center gap-2 rounded-md border border-(--border) bg-(--card) p-2">
                    <span className="h-1.5 rounded-full bg-(--muted-foreground)" />
                    <span className="h-1.5 w-2/3 rounded-full bg-(--muted-foreground)" />
                    <span className="h-2.5 w-1/3 btn-brand rounded-sm" />
                </span>
            </span>
        </span>
    );
}
