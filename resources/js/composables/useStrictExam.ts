import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Strict exam mode on the mock page (2027-01-01). Reports to the server when the student leaves
 * the exam screen: the tab or window loses focus or is hidden (another tab, app, window, a locked
 * phone), full screen is left, or another page of the site is opened (asked first). The server
 * decides: the first time is a warning, the second time the mock fails (MockExams::strictLeft).
 * A reload or closing the tab is not reported (it cannot be told apart reliably).
 */
export function useStrictExam(options: { active: () => boolean; sessionId: () => number; baseUrl: () => string }) {
    const fullscreenSupported = typeof document !== 'undefined' && !!document.fullscreenEnabled;
    const isFullscreen = ref(typeof document !== 'undefined' && !!document.fullscreenElement);
    /** Full screen was refused by the browser: the mock goes on without it. */
    const fullscreenRefused = ref(false);
    /** A page of the site the student asked to open, waiting for them to confirm leaving the mock. */
    const pendingLeave = ref<string | null>(null);
    let lastReport = 0;
    let unloading = false;
    let leaving = false;

    function report(kind: 'hidden' | 'blur' | 'fullscreen' | 'navigate') {
        if (!options.active() || unloading || leaving) return;
        const now = Date.now();
        // One switch fires several events (blur, then hidden): count it once.
        if (now - lastReport < 2500) return;
        lastReport = now;
        router.post('/questions/mocks/' + options.sessionId() + '/left', { kind }, { preserveScroll: true, preserveState: true, async: true });
    }

    async function enterFullscreen() {
        if (!fullscreenSupported || document.fullscreenElement) return;
        try {
            await document.documentElement.requestFullscreen();
        } catch {
            fullscreenRefused.value = true;
        }
    }

    function confirmLeave() {
        const url = pendingLeave.value;
        pendingLeave.value = null;
        if (!url) return;
        report('navigate');
        leaving = true;
        if (document.fullscreenElement) void document.exitFullscreen().catch(() => undefined);
        router.visit(url);
    }

    const onVisibility = () => document.visibilityState === 'hidden' && report('hidden');
    const onBlur = () => report('blur');
    const onFullscreen = () => {
        isFullscreen.value = !!document.fullscreenElement;
        if (!document.fullscreenElement) report('fullscreen');
    };
    const onUnload = () => {
        unloading = true;
    };
    let removeGuard: (() => void) | null = null;

    onMounted(() => {
        document.addEventListener('visibilitychange', onVisibility);
        window.addEventListener('blur', onBlur);
        document.addEventListener('fullscreenchange', onFullscreen);
        window.addEventListener('beforeunload', onUnload);
        // Opening another page of the site is leaving the exam: ask first.
        removeGuard = router.on('before', (event) => {
            const visit = event.detail.visit;
            if (!options.active() || leaving || visit.method !== 'get' || visit.url.pathname === options.baseUrl()) return;
            event.preventDefault();
            pendingLeave.value = visit.url.href;
        });
    });
    onBeforeUnmount(() => {
        document.removeEventListener('visibilitychange', onVisibility);
        window.removeEventListener('blur', onBlur);
        document.removeEventListener('fullscreenchange', onFullscreen);
        window.removeEventListener('beforeunload', onUnload);
        removeGuard?.();
    });

    return { fullscreenSupported, isFullscreen, fullscreenRefused, pendingLeave, enterFullscreen, confirmLeave };
}

/** Full screen from a click (before the mock opens), so the exam starts in it. Never throws. */
export function requestExamFullscreen(): void {
    if (typeof document === 'undefined' || !document.fullscreenEnabled || document.fullscreenElement) return;
    void document.documentElement.requestFullscreen().catch(() => undefined);
}
