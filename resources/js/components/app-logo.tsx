import AppLogoIcon from '@/components/app-logo-icon';

export default function AppLogo() {
    return (
        <>
            <div className="flex aspect-square size-8 shrink-0 items-center justify-center">
                <AppLogoIcon className="size-8 object-contain" />
            </div>
            <div className="ml-1 grid flex-1 text-left">
                <span className="truncate text-sm leading-tight font-semibold text-heading">
                    Freelance
                </span>
                <span className="truncate text-xs leading-tight text-muted-foreground">
                    Client &amp; Invoice Tracker
                </span>
            </div>
        </>
    );
}
