/** Animated galaxy behind the home page. Purely decorative; styles live in app.css. */
export function GalaxyBackground() {
    return (
        <div className="galaxy" aria-hidden="true">
            <div className="galaxy-spin">
                <div className="galaxy-band" />
                <div className="galaxy-stars-far" />
                <div className="galaxy-stars" />
            </div>
            <div className="galaxy-nebula galaxy-nebula-sky" />
            <div className="galaxy-nebula galaxy-nebula-indigo" />
            <div className="galaxy-nebula galaxy-nebula-violet" />
            <div className="galaxy-nebula galaxy-nebula-purple" />
        </div>
    );
}
