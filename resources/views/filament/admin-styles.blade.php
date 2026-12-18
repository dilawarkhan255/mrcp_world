{{-- "Clinical Navy", the look of the admin panel (2026-12-18). Filament ships precompiled CSS, so the
     panel is styled here by hand: a deep navy sidebar, calm white cards on a cool grey page, one blue
     accent, and the logo's colours kept for the logo itself. Light and dark. --}}
<style>
    :root {
        --mw-navy: #0b2a6f;
        --mw-navy-950: #071634;
        --mw-side: #0a1a3f;
        --mw-side-2: #0f2452;
        --mw-accent: #1e6fd9;
        --mw-accent-2: #38bdf8;
        --mw-page: #f4f6fb;
        --mw-card: #ffffff;
        --mw-line: #e6eaf2;
        --mw-ink: #0f172a;
        --mw-muted: #64748b;
        --mw-primary-gradient: linear-gradient(135deg, #0b2a6f 0%, #1e50b8 55%, #1e6fd9 100%);
        --mw-shadow: 0 1px 2px rgba(16, 24, 40, 0.04), 0 1px 3px rgba(16, 24, 40, 0.06);
        --mw-shadow-lg: 0 12px 32px -14px rgba(11, 42, 111, 0.35);
    }
    .dark {
        --mw-side: #0a1530;
        --mw-side-2: #13214a;
        --mw-page: #0b1220;
        --mw-card: #111a2e;
        --mw-line: #1f2a40;
        --mw-ink: #e6eaf2;
        --mw-muted: #a9b4c7;
        --mw-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
    }

    /* ---------- Page ---------- */
    .fi-body { background-color: var(--mw-page); }
    .fi-header-heading { letter-spacing: -0.02em; font-weight: 700; }
    .fi-header-subheading { color: var(--mw-muted); }

    /* ---------- Sidebar: deep navy in both modes ---------- */
    .fi-sidebar-header, .fi-topbar > nav { height: 4.5rem; min-height: 4.5rem; }
    .fi-sidebar, .dark .fi-sidebar { background: var(--mw-side) !important; border-right: 1px solid rgba(255, 255, 255, 0.06); }
    .fi-sidebar-header { position: relative; z-index: 10; flex-shrink: 0; }
    .fi-sidebar-header, .dark .fi-sidebar-header {
        justify-content: center;
        background: var(--mw-side) !important; box-shadow: none !important; --tw-ring-shadow: 0 0 #0000 !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }
    /* The white-lettered logo on navy, whatever the mode. */
    .fi-sidebar-header .fi-logo.dark\:hidden { display: none !important; }
    .fi-sidebar-header .fi-logo.dark\:flex { display: flex !important; }
    .fi-sidebar-header .fi-icon-btn.ms-auto { display: none !important; }
    .fi-sidebar-nav { overscroll-behavior: contain; scrollbar-width: thin; padding: 1rem 0.75rem !important; row-gap: 1.25rem !important; scrollbar-color: rgba(255, 255, 255, 0.14) transparent; }
    .fi-sidebar-nav::-webkit-scrollbar { width: 6px; }
    .fi-sidebar-nav::-webkit-scrollbar-thumb { border-radius: 9999px; background: rgba(255, 255, 255, 0.14); }
    .fi-sidebar-group-label, .fi-sidebar-group-button span { color: rgba(203, 213, 245, 0.5) !important; letter-spacing: 0.08em; text-transform: uppercase; font-size: 0.68rem !important; font-weight: 600 !important; }
    .fi-sidebar-group-collapse-button svg { color: rgba(203, 213, 245, 0.45) !important; }
    .fi-sidebar-item a, .fi-sidebar-item button { position: relative; border-radius: 0.625rem; padding-top: 0.55rem; padding-bottom: 0.55rem; transition: background 150ms ease, color 150ms ease; }
    .fi-sidebar-item-label { font-size: 0.875rem; font-weight: 500; color: rgba(226, 232, 255, 0.78) !important; }
    .fi-sidebar-item-icon { color: rgba(203, 213, 245, 0.55) !important; }
    .fi-sidebar-item a:hover, .fi-sidebar-item button:hover,
    .dark .fi-sidebar-item a:hover, .dark .fi-sidebar-item button:hover { background-color: rgba(255, 255, 255, 0.06) !important; }
    .fi-sidebar-item a:hover .fi-sidebar-item-label, .fi-sidebar-item a:hover .fi-sidebar-item-icon { color: #fff !important; }
    .fi-sidebar-item-active > a, .fi-sidebar-item-active > button,
    .dark .fi-sidebar-item-active > a, .dark .fi-sidebar-item-active > button {
        background: linear-gradient(90deg, rgba(56, 189, 248, 0.18), rgba(30, 111, 217, 0.10)) !important;
        box-shadow: inset 0 0 0 1px rgba(56, 189, 248, 0.18);
    }
    .fi-sidebar-item-active > a::before { content: ''; position: absolute; left: -0.75rem; top: 0.45rem; bottom: 0.45rem; width: 3px; border-radius: 0 3px 3px 0; background: var(--mw-accent-2); }
    .fi-sidebar-item-active .fi-sidebar-item-label { color: #fff !important; font-weight: 600; }
    .fi-sidebar-item-active .fi-sidebar-item-icon { color: var(--mw-accent-2) !important; }
    .fi-sidebar .fi-badge { background: rgba(56, 189, 248, 0.16) !important; color: #bae6fd !important; --tw-ring-color: rgba(56, 189, 248, 0.25) !important; }

    /* ---------- Top bar: clean white (dark: card colour) ---------- */
    .fi-topbar { z-index: 30; }
    .fi-topbar > nav { box-shadow: none !important; --tw-ring-shadow: 0 0 #0000 !important; border-bottom: 1px solid var(--mw-line); background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px); }
    .dark .fi-topbar > nav { background: rgba(17, 26, 46, 0.9); }
    .fi-topbar .fi-global-search-field input { border-radius: 0.625rem; }
    .mw-topbar-btn { align-items: center; justify-content: center; width: 2.5rem; height: 2.5rem; border-radius: 0.625rem; border: 1px solid var(--mw-line); color: var(--mw-muted); transition: background 150ms ease, color 150ms ease, border-color 150ms ease; }
    .mw-topbar-btn:hover { background: rgba(30, 111, 217, 0.08); color: var(--mw-accent); border-color: rgba(30, 111, 217, 0.3); }
    .mw-topbar-btn.mw-appearance, .mw-topbar-btn.mw-topbar-toggle { display: inline-flex; }
    .fi-topbar-open-sidebar-btn, .fi-topbar-close-sidebar-btn { display: none !important; }

    /* ---------- Buttons, links, switches: one blue accent ---------- */
    .fi-btn.fi-btn-color-primary:not(.fi-btn-outlined) {
        background-image: var(--mw-primary-gradient) !important; box-shadow: 0 6px 16px -8px rgba(30, 80, 184, 0.7);
        transition: filter 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
    }
    .fi-btn.fi-btn-color-primary:not(.fi-btn-outlined):hover { filter: brightness(1.08); transform: translateY(-1px); box-shadow: 0 10px 22px -10px rgba(30, 80, 184, 0.8); }
    .fi-btn.fi-btn-color-primary:not(.fi-btn-outlined), .fi-btn.fi-btn-color-primary:not(.fi-btn-outlined) * { color: #fff !important; }
    .fi-btn { border-radius: 0.625rem !important; }
    button[role="switch"][aria-checked="true"] { background: var(--mw-accent) !important; }
    .fi-link.fi-color-primary, .fi-link.fi-color-primary > span { color: #1e50b8 !important; }
    .dark .fi-link.fi-color-primary, .dark .fi-link.fi-color-primary > span { color: #7cb4ff !important; }

    /* ---------- Cards and sections ---------- */
    .fi-section, .fi-ta-ctn, .fi-wi-stats-overview-stat {
        border-radius: 0.875rem !important; background: var(--mw-card) !important;
        box-shadow: var(--mw-shadow) !important; --tw-ring-color: var(--mw-line) !important;
    }
    .fi-section-header-heading { font-weight: 650; letter-spacing: -0.01em; }
    .fi-section-header-icon { color: var(--mw-accent) !important; }
    .fi-ta-empty-state-icon-ctn { background: rgba(30, 111, 217, 0.08) !important; }
    .fi-ta-empty-state-icon { color: var(--mw-accent) !important; }
    .fi-wi-stats-overview > .fi-wi-stats-overview-header, .fi-wi-stats-overview-header-heading { letter-spacing: -0.01em; }

    /* Stat cards: the icon on a soft tile, a large number, a quiet hover. */
    .fi-wi-stats-overview-stat { padding: 1.25rem !important; transition: box-shadow 150ms ease, transform 150ms ease; }
    a.fi-wi-stats-overview-stat:hover { box-shadow: var(--mw-shadow-lg) !important; transform: translateY(-2px); }
    .fi-wi-stats-overview-stat-icon {
        width: 2.25rem !important; height: 2.25rem !important; padding: 0.5rem; border-radius: 0.625rem;
        background: rgba(30, 111, 217, 0.09); color: var(--mw-accent) !important;
    }
    .dark .fi-wi-stats-overview-stat-icon { background: rgba(56, 189, 248, 0.12); color: var(--mw-accent-2) !important; }
    .fi-wi-stats-overview-stat-label { font-weight: 600; color: var(--mw-muted) !important; font-size: 0.8rem !important; text-transform: uppercase; letter-spacing: 0.05em; }
    .fi-wi-stats-overview-stat-value { font-size: 1.85rem !important; letter-spacing: -0.02em; font-weight: 700 !important; color: var(--mw-ink) !important; }
    .fi-wi-stats-overview-stat-description { font-size: 0.8rem !important; }
    /* Five cards in one row on a wide screen (Filament's own grid stops at three). */
    @media (min-width: 1280px) { .fi-wi-stats-overview-stats-ctn { grid-template-columns: repeat(5, minmax(0, 1fr)) !important; } }

    /* ---------- Tables ---------- */
    .fi-ta-header-cell, .mw-yajra table.dataTable thead th {
        text-transform: uppercase; letter-spacing: 0.05em; font-size: 0.72rem !important; color: var(--mw-muted) !important;
        background: rgba(148, 163, 184, 0.07) !important;
    }
    .fi-ta-row:hover, .mw-yajra table.dataTable tbody tr:hover { background: rgba(30, 111, 217, 0.035) !important; }
    /* Row action icons: quiet grey, their own colour on hover. */
    .mw-yajra td.mw-yajra-actions .fi-icon-btn, .fi-ta-actions .fi-icon-btn { color: #94a3b8 !important; border-radius: 0.5rem; }
    .mw-yajra td.mw-yajra-actions .fi-icon-btn:hover, .fi-ta-actions .fi-icon-btn:hover { color: var(--mw-accent) !important; background: rgba(30, 111, 217, 0.08); }
    .mw-yajra td.mw-yajra-actions .fi-icon-btn.fi-color-danger:hover, .fi-ta-actions .fi-icon-btn.fi-color-danger:hover { color: #dc2626 !important; background: rgba(220, 38, 38, 0.08); }
    .mw-yajra .dt-paging .dt-paging-button.current { background: var(--mw-primary-gradient) !important; color: #fff !important; border-color: transparent !important; border-radius: 0.5rem; }

    /* Table thumbnails (past paper covers, atlas images): the whole picture fits, on a soft tile. */
    .mw-thumb { object-fit: contain !important; border-radius: 0.5rem; padding: 3px; background: rgba(148, 163, 184, 0.12); border: 1px solid rgba(148, 163, 184, 0.25); }
    .mw-yajra .fi-ta-image img { max-width: 56px; max-height: 40px; }
    .fi-fo-file-upload .filepond--root { max-width: 32rem; }

    /* ---------- Create / Edit / View windows (App\Filament\Support\CrudModal) ---------- */
    /* No overflow: hidden here: it would stop the sticky header and footer from sticking. */
    .fi-modal-window { border-radius: 1rem !important; box-shadow: 0 25px 60px -20px rgba(7, 22, 52, 0.5) !important; }
    .fi-modal-window::before { content: ''; position: absolute; inset: 0 0 auto 0; height: 3px; background: linear-gradient(90deg, #0b2a6f, #1e6fd9, #38bdf8); border-radius: 1rem 1rem 0 0; z-index: 30; }
    .fi-modal-window .fi-modal-header.fi-sticky { border-radius: 1rem 1rem 0 0; padding-top: 1.5rem; background: linear-gradient(180deg, rgba(30, 111, 217, 0.05), transparent 70%), var(--mw-card); }
    .fi-modal-window .fi-modal-footer.fi-sticky { border-radius: 0 0 1rem 1rem; background: rgba(248, 250, 252, 0.96); backdrop-filter: blur(6px); }
    .dark .fi-modal-window .fi-modal-footer.fi-sticky { background: rgba(17, 26, 46, 0.96); }
    .fi-modal-window .fi-modal-heading { font-size: 1.15rem; letter-spacing: -0.01em; }
    .fi-modal-header .fi-modal-icon { color: var(--mw-accent) !important; }
    .fi-modal-header :has(> .fi-modal-icon) { background: rgba(30, 111, 217, 0.1) !important; }
    .fi-modal-window .fi-modal-content { padding-top: 1.25rem; padding-bottom: 1.25rem; }
    .fi-modal-close-btn { border-radius: 0.5rem; }
    .fi-modal-close-btn:hover { background: rgba(30, 111, 217, 0.08); }
    .fi-modal-window .fi-section { box-shadow: none !important; border: 1px solid var(--mw-line); }

    /* ---------- Dashboard: the navy welcome banner (DashboardHero) ---------- */
    .mw-hero {
        position: relative; overflow: hidden; border-radius: 1.125rem; padding: 1.75rem; color: #fff;
        background:
            radial-gradient(60rem 18rem at 110% -40%, rgba(56, 189, 248, 0.35), transparent 60%),
            radial-gradient(40rem 16rem at -10% 130%, rgba(30, 111, 217, 0.45), transparent 60%),
            linear-gradient(135deg, #071634 0%, #0b2a6f 55%, #123f8f 100%);
        box-shadow: 0 18px 40px -24px rgba(7, 22, 52, 0.8);
    }
    .mw-hero::after { /* a faint grid, like squared paper */
        content: ''; position: absolute; inset: 0; pointer-events: none; opacity: 0.08;
        background-image: linear-gradient(rgba(255, 255, 255, 0.6) 1px, transparent 1px), linear-gradient(90deg, rgba(255, 255, 255, 0.6) 1px, transparent 1px);
        background-size: 28px 28px; mask-image: linear-gradient(90deg, transparent, #000 60%);
    }
    .mw-hero > * { position: relative; z-index: 1; }
    .mw-hero__top { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 1.25rem; }
    .mw-hero__date { font-size: 0.75rem; font-weight: 600; letter-spacing: 0.08em; text-transform: uppercase; color: #93c5fd; }
    .mw-hero__title { margin-top: 0.35rem; font-size: 1.75rem; line-height: 1.2; font-weight: 700; letter-spacing: -0.02em; }
    .mw-hero__lead { margin-top: 0.35rem; color: rgba(226, 232, 255, 0.78); font-size: 0.95rem; }
    .mw-hero__actions { display: flex; flex-wrap: wrap; gap: 0.5rem; }
    .mw-hero__btn {
        display: inline-flex; align-items: center; gap: 0.4rem; height: 2.5rem; padding: 0 1rem; border-radius: 0.625rem;
        font-size: 0.875rem; font-weight: 600; color: #fff; background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.18); transition: background 150ms ease, transform 150ms ease;
    }
    .mw-hero__btn:hover { background: rgba(255, 255, 255, 0.16); transform: translateY(-1px); }
    .mw-hero__btn--primary { background: #fff; color: #0b2a6f; border-color: #fff; }
    .mw-hero__btn--primary:hover { background: #eaf2ff; }
    .mw-hero__btn-icon { width: 1rem; height: 1rem; }
    .mw-hero__figures { display: grid; gap: 0.75rem; margin-top: 1.5rem; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    @media (min-width: 1024px) { .mw-hero__figures { grid-template-columns: repeat(var(--mw-cols, 4), minmax(0, 1fr)); } }
    .mw-hero__figure {
        display: flex; flex-direction: column; padding: 0.9rem 1rem; border-radius: 0.875rem;
        background: rgba(255, 255, 255, 0.07); border: 1px solid rgba(255, 255, 255, 0.12); transition: background 150ms ease;
    }
    a.mw-hero__figure:hover { background: rgba(255, 255, 255, 0.13); }
    .mw-hero__figure dt { font-size: 0.75rem; font-weight: 600; letter-spacing: 0.05em; text-transform: uppercase; color: rgba(191, 219, 254, 0.85); }
    .mw-hero__figure dd { margin-top: 0.25rem; font-size: 1.75rem; font-weight: 700; letter-spacing: -0.02em; font-variant-numeric: tabular-nums; }
    .mw-hero__figure span { font-size: 0.75rem; color: rgba(226, 232, 255, 0.6); }
    .mw-hero__waiting { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid rgba(255, 255, 255, 0.12); font-size: 0.85rem; }
    .mw-hero__waiting-icon { width: 1.1rem; height: 1.1rem; color: #fcd34d; }
    .mw-hero__waiting-label { color: rgba(226, 232, 255, 0.8); margin-right: 0.25rem; }
    .mw-hero__chip { display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.25rem 0.7rem; border-radius: 9999px; background: rgba(252, 211, 77, 0.14); border: 1px solid rgba(252, 211, 77, 0.3); color: #fde68a; transition: background 150ms ease; }
    .mw-hero__chip:hover { background: rgba(252, 211, 77, 0.24); }
    .mw-hero__chip strong { color: #fff; }

    /* ---------- Dashboard: the publishing workflow ---------- */
    .mw-workflow { display: grid; gap: 1rem; grid-template-columns: repeat(1, minmax(0, 1fr)); }
    @media (min-width: 768px) { .mw-workflow { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1280px) { .mw-workflow { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    .mw-workflow__step { display: flex; flex-direction: column; gap: 0.5rem; padding: 1.1rem; border-radius: 0.75rem; border: 1px solid var(--mw-line); background: var(--mw-page); transition: border-color 150ms ease, box-shadow 150ms ease; }
    .mw-workflow__step:hover { border-color: rgba(30, 111, 217, 0.35); box-shadow: var(--mw-shadow-lg); }
    .mw-workflow__head { display: flex; align-items: center; justify-content: space-between; }
    .mw-workflow__badge { display: inline-flex; align-items: center; justify-content: center; width: 1.75rem; height: 1.75rem; border-radius: 9999px; background: var(--mw-primary-gradient); color: #fff; font-weight: 700; font-size: 0.8rem; }
    .mw-workflow__icon { width: 1.25rem; height: 1.25rem; color: var(--mw-accent); }
    .dark .mw-workflow__icon { color: var(--mw-accent-2); }
    .mw-workflow__title { font-weight: 700; font-size: 0.95rem; }
    .mw-workflow__body { flex: 1; font-size: 0.85rem; line-height: 1.5; color: var(--mw-muted); }

    /* ---------- Sign in, forgot password: the brand behind a clean card ---------- */
    .fi-simple-layout {
        background:
            radial-gradient(50rem 24rem at 85% -10%, rgba(56, 189, 248, 0.28), transparent 60%),
            radial-gradient(40rem 22rem at 0% 110%, rgba(30, 111, 217, 0.4), transparent 60%),
            linear-gradient(160deg, #071634 0%, #0b2a6f 60%, #10347f 100%) !important;
    }
    .fi-simple-main {
        border-radius: 1.25rem !important; box-shadow: 0 30px 70px -30px rgba(0, 0, 0, 0.6) !important;
        --tw-ring-color: rgba(255, 255, 255, 0.1) !important;
    }
    .fi-simple-header-heading { letter-spacing: -0.02em; }
    .fi-simple-header .fi-logo { margin-bottom: 0.5rem; }

    /* ---------- The bell opens a dropdown under the top bar, not a panel from the side ---------- */
    [data-fi-modal-id="database-notifications"] .fi-modal-close-overlay { background: transparent !important; }
    [data-fi-modal-id="database-notifications"] .fi-modal-slide-over-window {
        position: fixed; top: 4rem; right: 1rem; left: auto;
        width: min(calc(100vw - 1rem), 24rem); max-width: 24rem;
        height: auto !important; max-height: min(75vh, 36rem);
        border-radius: 0.875rem; border: 1px solid var(--mw-line);
        box-shadow: 0 18px 40px -16px rgba(11, 42, 111, 0.35) !important;
        transform: none !important; transition: opacity 150ms ease !important;
    }
    .dark [data-fi-modal-id="database-notifications"] .fi-modal-slide-over-window { box-shadow: 0 18px 40px -16px rgba(0, 0, 0, 0.6) !important; }
    @media (max-width: 640px) {
        [data-fi-modal-id="database-notifications"] .fi-modal-slide-over-window { right: 0.5rem; }
    }
</style>
