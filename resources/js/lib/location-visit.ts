/**
 * Logging in as staff ends with Inertia::location('/admin'). Inertia marks that
 * visit in sessionStorage, but the admin panel is not an Inertia page, so the
 * mark stays there. The next student page opened in that tab then reads its
 * page from an empty history entry, fails, loads itself a second time, and any
 * scroll in between throws "Cannot read properties of null (reading 'page')"
 * (Inertia 2.0.3 reads window.history.state.page without a null check).
 *
 * The mark is only useful when the history entry holds an Inertia page; for a
 * fresh entry the normal start-up is the right one, so the mark is dropped.
 */
export const LOCATION_VISIT_KEY = 'inertiaLocationVisit';

export function forgetStaleLocationVisit(): void {
    if (typeof window === 'undefined') {
        return;
    }

    try {
        const state = window.history.state as { page?: unknown } | null;
        if (!state?.page && window.sessionStorage.getItem(LOCATION_VISIT_KEY) !== null) {
            window.sessionStorage.removeItem(LOCATION_VISIT_KEY);
        }
    } catch {
        // sessionStorage can be blocked (private mode, strict settings): nothing to clean up then.
    }
}
