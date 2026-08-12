/**
 * Thin wrapper around the Plausible snippet injected in app.blade.php.
 *
 * Every call is a no-op when the script is absent (local dev, admin pages, or an
 * ad-blocker), so components never have to guard for it.
 */

type EventProps = Record<string, string | number | boolean>;

declare global {
    interface Window {
        plausible?: ((
            event: string,
            options?: { props?: EventProps; callback?: () => void },
        ) => void) & { q?: unknown[] };
    }
}

export function useAnalytics() {
    const track = (event: string, props?: EventProps): void => {
        if (typeof window === 'undefined') {
            return;
        }

        if (typeof window.plausible === 'function') {
            window.plausible(event, props ? { props } : undefined);

            return;
        }

        if (import.meta.env.DEV) {
            console.debug('[analytics]', event, props ?? {});
        }
    };

    return {
        track,

        /** "Download CV" button in the public header/hero. */
        trackCvDownload: (location: string = 'header') => track('Download CV', { location }),

        /** Any "Hubungi" / "Get in touch" affordance. */
        trackContactIntent: (location: string) => track('Contact Intent', { location }),

        /** Contact form actually submitted and accepted. */
        trackContactSubmitted: () => track('Contact Submitted'),

        /** Someone opened a project detail page from a card. */
        trackProjectOpen: (slug: string, location: string = 'home') =>
            track('Project Opened', { slug, location }),

        /** Outbound click (live site, repository, embedded media). */
        trackOutbound: (url: string) => track('Outbound Link', { url }),
    };
}
