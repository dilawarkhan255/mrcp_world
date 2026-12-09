import { postJson } from '@/lib/post-json';
import { onBeforeUnmount, onMounted, type Ref, watch } from 'vue';

/**
 * Content protection for students and visitors (staff are exempt), on every
 * page except the subscription pages: the student app, every MCQ, quiz and
 * explanation screen, the free demo and the landing page.
 *
 * - Shortcuts are blocked: copy, cut, select all, save, print, view source,
 *   the developer tools (F12, Ctrl/Cmd+Shift+I/J/C) and the screenshot
 *   shortcuts the browser can see (Print Screen, Win+Shift+S, Cmd+Shift+3/4/5,
 *   the browsers' own Ctrl+Shift+S). Print Screen also empties the clipboard,
 *   so the captured picture is not kept there.
 * - Copying, cutting, the context menu, dragging and selecting are blocked
 *   outside form fields; a long press on a phone gets no callout (app.css).
 * - Printing prints a notice instead of the page (app.css, @media print).
 * - A watermark with the student's email, ID, date and time covers the page;
 *   it is put back at once if someone removes or changes it.
 * - Open developer tools and repeated screenshot attempts are reported to the
 *   server (protection_events), so the admin can see which account it was.
 *
 * The page is never hidden or blurred: the owner chose not to (2026-12-09).
 * A browser cannot stop the operating system's own screenshot tools, a phone's
 * screenshot buttons or a camera; the watermark makes such a picture traceable.
 *
 * Android: if the app is ever wrapped as an Android app (WebView / Capacitor),
 * set WindowManager.LayoutParams.FLAG_SECURE on the activity
 * (getWindow().setFlags(FLAG_SECURE, FLAG_SECURE)): the OS then blocks
 * screenshots and screen recording, which a web page cannot do.
 */
const BLOCKED_KEYS = new Set(['c', 'x', 'a', 's', 'p', 'u']);
const CLIPBOARD_NOTICE = 'Screenshots and copying are not allowed on this site.';

type EventType = 'printscreen' | 'capture_shortcut' | 'devtools' | 'focus_loss' | 'print';

let signedIn = false;
const lastSent: Partial<Record<EventType, number>> = {};

/** Reports a suspicious action for a signed-in student, at most once a minute per kind. */
function report(type: EventType) {
    if (!signedIn) return;
    const now = Date.now();
    if (now - (lastSent[type] ?? 0) < 60_000) return;
    lastSent[type] = now;
    postJson('/protection/events', { type, page: window.location.pathname.slice(0, 255) }).catch(() => undefined);
}

function isEditable(target: EventTarget | null): boolean {
    if (!(target instanceof HTMLElement)) return false;
    return target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName);
}

function block(event: Event) {
    if (!isEditable(event.target)) event.preventDefault();
}

/** Copy and cut outside a form field: block it and leave nothing on the clipboard. */
function blockClipboard(event: ClipboardEvent) {
    if (isEditable(event.target)) return;
    event.preventDefault();
    event.clipboardData?.setData('text/plain', '');
    event.clipboardData?.setData('text/html', '');
}

function emptyClipboard() {
    navigator.clipboard?.writeText(CLIPBOARD_NOTICE).catch(() => undefined);
}

function onKeyDown(event: KeyboardEvent) {
    const key = event.key.toLowerCase();
    const mod = event.ctrlKey || event.metaKey;
    const editable = isEditable(event.target);

    // Copy, cut, select all (allowed inside form fields), save, print and view source.
    if (mod && !event.shiftKey && BLOCKED_KEYS.has(key) && !(editable && ['c', 'x', 'a'].includes(key))) {
        event.preventDefault();
        if (key === 'p') report('print');
    }
    // Ctrl+Insert copies and Shift+Delete cuts, like Ctrl+C and Ctrl+X.
    if (!editable && ((mod && event.key === 'Insert') || (event.shiftKey && event.key === 'Delete'))) event.preventDefault();
    // Developer tools: F12 and Ctrl/Cmd+Shift+I / J / C (Cmd+Option+I / J / C on a Mac).
    if (event.key === 'F12' || (mod && (event.shiftKey || event.altKey) && ['i', 'j', 'c'].includes(key))) {
        event.preventDefault();
        report('devtools');
    }
    // Screenshot shortcuts: Win+Shift+S, Cmd+Shift+3/4/5, the browsers' Ctrl+Shift+S.
    if ((event.metaKey && event.shiftKey && ['s', '3', '4', '5', '#', '$', '%'].includes(key)) || (event.ctrlKey && event.shiftKey && key === 's')) {
        event.preventDefault();
        emptyClipboard();
        report('capture_shortcut');
    }
    if (event.key === 'PrintScreen') {
        event.preventDefault();
        emptyClipboard();
        report('printscreen');
    }
}

/** Windows often sends only the key-up of Print Screen: empty the clipboard then too. */
function onKeyUp(event: KeyboardEvent) {
    if (event.key === 'PrintScreen') {
        emptyClipboard();
        report('printscreen');
    }
}

/** Leaving the window five times in a minute is reported once (nothing is hidden). */
let blurTimes: number[] = [];
function onBlur() {
    const now = Date.now();
    blurTimes = [...blurTimes.filter((time) => now - time < 60_000), now];
    if (blurTimes.length >= 5) {
        blurTimes = [];
        report('focus_loss');
    }
}

function onBeforePrint() {
    report('print');
}

/*
 * Developer tools: a docked panel makes the window's outer size much larger
 * than the page. The check is cheap (two subtractions every two seconds). It
 * shows a small notice and reports it; the page stays visible.
 */
let devtoolsTimer: number | undefined;
let devtoolsNotice: HTMLElement | null = null;
function checkDevtools() {
    const open = window.outerWidth - window.innerWidth > 160 || window.outerHeight - window.innerHeight > 200;
    if (open && !devtoolsNotice) {
        devtoolsNotice = document.createElement('div');
        devtoolsNotice.setAttribute('role', 'status');
        devtoolsNotice.className = 'mw-devtools-notice';
        devtoolsNotice.textContent = 'Developer tools are not allowed on this site. This visit has been recorded.';
        document.body.appendChild(devtoolsNotice);
        report('devtools');
    } else if (!open && devtoolsNotice) {
        devtoolsNotice.remove();
        devtoolsNotice = null;
    }
}

/*
 * Watermark: a fixed layer over the page with the student's email, ID, date and
 * time, repeated diagonally. It ignores clicks (pointer-events: none) and is put
 * back at once if it is removed or its style is changed (MutationObserver).
 */
let watermarkLabel: string | null = null;
let watermarkEl: HTMLElement | null = null;
let watermarkObserver: MutationObserver | null = null;
let clockTimer: number | undefined;

function stamp(): string {
    const now = new Date();
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}`;
}

function watermarkImage(text: string): string {
    const safe = text.replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char] ?? char);
    const svg =
        `<svg xmlns="http://www.w3.org/2000/svg" width="320" height="180">` +
        `<text x="10" y="105" transform="rotate(-24 160 90)" font-family="Inter, sans-serif" font-size="13" fill="#64748b">${safe}</text></svg>`;
    return `url("data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}")`;
}

const WATERMARK_STYLE = 'position:fixed;inset:0;z-index:2147483646;pointer-events:none;user-select:none;opacity:0.16;background-repeat:repeat;';

function paintWatermark() {
    if (!watermarkLabel) return;
    if (!watermarkEl || !watermarkEl.isConnected) {
        watermarkEl = document.createElement('div');
        watermarkEl.setAttribute('aria-hidden', 'true');
        watermarkEl.dataset.mwWatermark = '';
        document.body.appendChild(watermarkEl);
        // Watch the layer itself: a changed style or class repaints it.
        watermarkObserver?.observe(watermarkEl, { attributes: true });
    }
    const style = WATERMARK_STYLE + `background-image:${watermarkImage(watermarkLabel + ' · ' + stamp())};`;
    if (watermarkEl.getAttribute('style') !== style) watermarkEl.setAttribute('style', style);
}

function startWatermark(label: string | null) {
    stopWatermark();
    watermarkLabel = label;
    if (!label) return;
    // Only the body's direct children and the layer are watched, so the rest of the page costs nothing.
    watermarkObserver = new MutationObserver(() => {
        if (!watermarkEl?.isConnected || watermarkEl.getAttribute('style')?.startsWith(WATERMARK_STYLE) !== true || watermarkEl.className) {
            if (watermarkEl) watermarkEl.className = '';
            paintWatermark();
        }
    });
    watermarkObserver.observe(document.body, { childList: true });
    paintWatermark();
    clockTimer = window.setInterval(paintWatermark, 30_000);
}

function stopWatermark() {
    watermarkObserver?.disconnect();
    watermarkObserver = null;
    window.clearInterval(clockTimer);
    watermarkEl?.remove();
    watermarkEl = null;
    watermarkLabel = null;
}

const EVENTS = ['contextmenu', 'dragstart', 'selectstart'] as const;
const CLIPBOARD_EVENTS = ['copy', 'cut'] as const;

export function useContentProtection(enabled: Ref<boolean>, watermark: Ref<string | null>) {
    function attach() {
        EVENTS.forEach((name) => document.addEventListener(name, block, true));
        CLIPBOARD_EVENTS.forEach((name) => document.addEventListener(name, blockClipboard, true));
        document.addEventListener('keydown', onKeyDown, true);
        document.addEventListener('keyup', onKeyUp, true);
        window.addEventListener('blur', onBlur);
        window.addEventListener('beforeprint', onBeforePrint);
        devtoolsTimer = window.setInterval(checkDevtools, 2000);
        document.documentElement.classList.add('content-protected');
        signedIn = !!watermark.value;
        startWatermark(watermark.value);
    }
    function detach() {
        EVENTS.forEach((name) => document.removeEventListener(name, block, true));
        CLIPBOARD_EVENTS.forEach((name) => document.removeEventListener(name, blockClipboard, true));
        document.removeEventListener('keydown', onKeyDown, true);
        document.removeEventListener('keyup', onKeyUp, true);
        window.removeEventListener('blur', onBlur);
        window.removeEventListener('beforeprint', onBeforePrint);
        window.clearInterval(devtoolsTimer);
        devtoolsNotice?.remove();
        devtoolsNotice = null;
        document.documentElement.classList.remove('content-protected');
        signedIn = false;
        stopWatermark();
    }
    onMounted(() => {
        if (enabled.value) attach();
    });
    watch(enabled, (on) => (on ? attach() : detach()));
    watch(watermark, (label) => {
        if (!enabled.value) return;
        signedIn = !!label;
        startWatermark(label);
    });
    onBeforeUnmount(detach);
}
