{{-- Brand polish for the admin panel. Filament ships precompiled CSS, so the
     dashboard uses these small hand-written classes instead of Tailwind. --}}
<style>
    /* The sidebar header and the top bar share one height, so their bottom borders line up. */
    .fi-sidebar-header, .fi-topbar > nav { height: 3.5rem; min-height: 3.5rem; }
    .fi-sidebar-header { justify-content: center; }
    /* The same colours as the student app (resources/css/app.css). */
    .fi-body { background-color: #f3f6fb; }
    .dark .fi-body { background-color: #0b1224; }
    .dark .fi-sidebar, .dark .fi-sidebar-header, .dark .fi-topbar > nav { background-color: #0e1730; }
    /* The top bar stays sticky above the page. Its 1px bottom border and the one under the logo
       form a single line (both bars are 3.5rem), so no extra strip is drawn below it. */
    .fi-topbar { z-index: 30; }
    /* Only the menu scrolls; the logo row stays above it, and the scrollbar is thin. */
    .fi-sidebar-header { position: relative; z-index: 10; flex-shrink: 0; }
    .fi-sidebar-nav { overscroll-behavior: contain; scrollbar-width: thin; scrollbar-color: #dde4ef transparent; }
    .dark .fi-sidebar-nav { scrollbar-color: #26304a transparent; }
    .fi-sidebar-nav::-webkit-scrollbar { width: 6px; }
    .fi-sidebar-nav::-webkit-scrollbar-thumb { border-radius: 9999px; background: #dde4ef; }
    .dark .fi-sidebar-nav::-webkit-scrollbar-thumb { background: #26304a; }
    .fi-sidebar-nav::-webkit-scrollbar-track { background: transparent; }
    .fi-sidebar-group-label { letter-spacing: 0.06em; text-transform: uppercase; font-size: 0.7rem; }
    .fi-header-heading { letter-spacing: -0.01em; }
    .fi-wi-stats-overview-stat { transition: box-shadow 150ms ease, transform 150ms ease; }
    a.fi-wi-stats-overview-stat:hover { box-shadow: 0 8px 24px -12px rgba(11, 42, 111, 0.45); transform: translateY(-1px); }
    .fi-section { border-radius: 0.875rem; }

    /* Top bar buttons: sidebar toggle and Day/Dark, the same size as Filament's bell. */
    .mw-topbar-btn { align-items: center; justify-content: center; width: 2.5rem; height: 2.5rem; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.35); color: rgb(100 116 139); transition: background 150ms ease, color 150ms ease, border-color 150ms ease; }
    .mw-topbar-btn:hover { border-color: rgba(11, 42, 111, 0.4); }
    .dark .mw-topbar-btn { border-color: rgba(148, 163, 184, 0.2); }
    .mw-topbar-btn.mw-appearance, .mw-topbar-btn.mw-topbar-toggle { display: inline-flex; }
    /* One menu button for every screen size (ours), like the student app. */
    .fi-topbar-open-sidebar-btn, .fi-topbar-close-sidebar-btn { display: none !important; }

    /* ---- The same look as the student app: flat bars with a 1px border, no shadows. ---- */
    .fi-topbar > nav { box-shadow: none !important; --tw-ring-shadow: 0 0 #0000 !important; border-bottom: 1px solid #dde4ef; background: rgba(255, 255, 255, 0.92); backdrop-filter: blur(8px); }
    .dark .fi-topbar > nav { border-bottom-color: #26304a; background: rgba(14, 23, 48, 0.92); }
    .fi-sidebar-header { box-shadow: none !important; --tw-ring-shadow: 0 0 #0000 !important; border-bottom: 1px solid #dde4ef; background: #fff; }
    .dark .fi-sidebar-header { border-bottom-color: #26304a; background: #0e1730; }
    .fi-sidebar { border-right: 1px solid #dde4ef; background: #fff; }
    .dark .fi-sidebar { border-right-color: #26304a; background: #0e1730; }
    .fi-sidebar-nav { padding: 0.75rem 0.5rem !important; row-gap: 0.35rem !important; }
    .fi-sidebar-item a, .fi-sidebar-item button { border-radius: 0.5rem; padding-top: 0.4rem; padding-bottom: 0.4rem; }
    .fi-sidebar-item-label { font-size: 0.875rem; font-weight: 500; }
    .fi-sidebar-item a:hover, .fi-sidebar-item button:hover { background-color: #eef2fa; }
    .dark .fi-sidebar-item a:hover, .dark .fi-sidebar-item button:hover { background-color: #172241; }
    .fi-sidebar-item-active .fi-sidebar-item-label { font-weight: 600; }
    .mw-topbar-btn:hover { background: rgba(11, 42, 111, 0.08); color: #0B2A6F; }
    .dark .mw-topbar-btn:hover { background: rgba(27, 184, 214, 0.12); color: #1BB8D6; }
    /* Filament's dark primary text uses the lighter shade, which is too dark for navy: use the logo's cyan. */
    /* The sidebar's own collapse button is replaced by the top bar toggle on desktop. */
    .fi-sidebar-header .fi-icon-btn.ms-auto { display: none !important; }

    /* ---- The logo's colour mix, as in the student app (resources/css/app.css). ---- */
    :root { --logo-gradient: linear-gradient(90deg, #f28c28 0%, #f5c518 22%, #2dbe4e 45%, #1bb8d6 68%, #1e6fd9 85%, #5b3fc4 100%);
            --logo-gradient-strong: linear-gradient(115deg, #c2410c 0%, #a16207 20%, #15803d 42%, #0e7490 64%, #1d4ed8 84%, #6d28d9 100%); }
    /* Icons stroked (outline icons) or filled (solid icons) with the logo gradient (partials/logo-gradient-defs). */
    .fi-sidebar-item:not(.fi-sidebar-item-active) .fi-sidebar-item-icon,
    .mw-yajra td.mw-yajra-actions .fi-icon-btn svg[stroke="currentColor"] { stroke: url(#mw-logo-stroke); }
    .mw-yajra td.mw-yajra-actions .fi-icon-btn svg[fill="currentColor"] { fill: url(#mw-logo-stroke); }
    .dark .fi-sidebar-item:not(.fi-sidebar-item-active) .fi-sidebar-item-icon,
    .dark .mw-yajra td.mw-yajra-actions .fi-icon-btn svg[stroke="currentColor"] { stroke: url(#mw-logo-stroke-dark); }
    .dark .mw-yajra td.mw-yajra-actions .fi-icon-btn svg[fill="currentColor"] { fill: url(#mw-logo-stroke-dark); }
    .mw-yajra td.mw-yajra-actions .fi-icon-btn:hover { background: rgba(30, 111, 217, 0.08); }
    /* The active sidebar item and the primary buttons: the deeper logo gradient with white text. */
    .fi-sidebar-item-active > a, .fi-sidebar-item-active > button,
    .dark .fi-sidebar-item-active > a, .dark .fi-sidebar-item-active > button,
    .fi-btn.fi-btn-color-primary:not(.fi-btn-outlined) {
        background-image: var(--logo-gradient-strong) !important; background-size: 140% 100%; background-position: 0 0;
        transition: background-position 0.3s ease, filter 0.2s ease; }
    .fi-sidebar-item-active > a:hover, .fi-btn.fi-btn-color-primary:not(.fi-btn-outlined):hover { background-position: 100% 0; filter: brightness(1.05); }
    .fi-sidebar-item-active .fi-sidebar-item-label, .fi-sidebar-item-active .fi-sidebar-item-icon,
    .dark .fi-sidebar-item-active .fi-sidebar-item-label, .dark .fi-sidebar-item-active .fi-sidebar-item-icon,
    .fi-btn.fi-btn-color-primary:not(.fi-btn-outlined), .fi-btn.fi-btn-color-primary:not(.fi-btn-outlined) * { color: #fff !important; }
    /* Toggles that are on, primary links and the current page of a table: the logo mix too. */
    button[role="switch"][aria-checked="true"]:not(.mw-season-switch__button) { background-image: var(--logo-gradient-strong) !important; }
    .fi-link.fi-color-primary > span { background-image: var(--logo-gradient-strong); -webkit-background-clip: text; background-clip: text; color: transparent; -webkit-text-fill-color: transparent; }
    .dark .fi-link.fi-color-primary > span { background-image: linear-gradient(115deg, #f5a24a, #f5c518, #4ade80, #22d3ee, #60a5fa, #a78bfa); }
    .fi-link.fi-color-primary svg[stroke="currentColor"] { stroke: url(#mw-logo-stroke); }
    .fi-link.fi-color-primary svg[fill="currentColor"] { fill: url(#mw-logo-stroke); }
    .mw-yajra .dt-paging .dt-paging-button.current { background-image: var(--logo-gradient-strong) !important; color: #fff !important; border-color: transparent !important; }

    /* Stat cards of the dashboard: the logo line on top, like the student cards. */
    .fi-wi-stats-overview-stat { position: relative; overflow: hidden; }
    .fi-wi-stats-overview-stat::before { content: ''; position: absolute; inset: 0 0 auto 0; height: 3px; background: var(--logo-gradient); }
    /* Dashboard widgets: the logo line on top of every card, rainbow section and empty-state icons. */
    .fi-wi-widget .fi-section, .fi-wi-table .fi-ta-ctn { position: relative; overflow: hidden; }
    .fi-wi-widget .fi-section::before, .fi-wi-table .fi-ta-ctn::before { content: ''; position: absolute; inset: 0 0 auto 0; height: 3px; background: var(--logo-gradient); z-index: 1; }
    .fi-section-header-icon, .fi-ta-empty-state-icon { stroke: url(#mw-logo-stroke); }
    .dark .fi-section-header-icon, .dark .fi-ta-empty-state-icon { stroke: url(#mw-logo-stroke-dark); }
    .fi-ta-empty-state-icon-ctn { background: linear-gradient(135deg, rgba(242, 140, 40, 0.16), rgba(45, 190, 78, 0.14), rgba(27, 184, 214, 0.16), rgba(91, 63, 196, 0.16)) !important; }
    /* Publishing workflow: gradient badges, icons and borders. */
    .mw-workflow__step { border: 1px solid transparent !important; background: linear-gradient(#fff, #fff) padding-box, var(--logo-gradient) border-box !important; }
    .dark .mw-workflow__step { background: linear-gradient(rgb(var(--gray-900)), rgb(var(--gray-900))) padding-box, var(--logo-gradient) border-box !important; }
    .mw-workflow__badge { background: var(--logo-gradient-strong) !important; }
    .mw-workflow__icon, .dark .mw-workflow__icon { stroke: url(#mw-logo-stroke); }
    .dark .mw-workflow__icon { stroke: url(#mw-logo-stroke-dark); }

    /* Table thumbnails (past paper covers, atlas images): the whole picture fits, on a soft tile. */
    .mw-thumb { object-fit: contain !important; border-radius: 0.5rem; padding: 3px; background: rgba(148, 163, 184, 0.12); border: 1px solid rgba(148, 163, 184, 0.25); }
    .mw-yajra .fi-ta-image img { max-width: 56px; max-height: 40px; }
    .fi-fo-file-upload .filepond--root { max-width: 32rem; }

    /* Create / Edit / View windows (App\Filament\Support\CrudModal): a centred card with the logo line on top,
       a tinted icon, a header and a button bar that stay put while the form scrolls. */
    /* No overflow: hidden here: it would stop the sticky header and footer from sticking. */
    .fi-modal-window { border-radius: 1rem !important; box-shadow: 0 25px 60px -20px rgba(11, 18, 36, 0.45) !important; }
    .fi-modal-window::before { content: ''; position: absolute; inset: 0 0 auto 0; height: 4px; background: var(--logo-gradient); border-radius: 1rem 1rem 0 0; z-index: 30; }
    .fi-modal-window .fi-modal-header.fi-sticky { border-radius: 1rem 1rem 0 0; }
    .fi-modal-window .fi-modal-footer.fi-sticky { border-radius: 0 0 1rem 1rem; }
    .fi-modal-window .fi-modal-header.fi-sticky { padding-top: 1.5rem; background: linear-gradient(180deg, rgba(27, 184, 214, 0.06), transparent 70%), #fff; }
    .dark .fi-modal-window .fi-modal-header.fi-sticky { background: linear-gradient(180deg, rgba(27, 184, 214, 0.08), transparent 70%), rgb(var(--gray-900)); }
    .fi-modal-window .fi-modal-heading { font-size: 1.15rem; letter-spacing: -0.01em; }
    .fi-modal-header .fi-modal-icon { stroke: url(#mw-logo-stroke); }
    .dark .fi-modal-header .fi-modal-icon { stroke: url(#mw-logo-stroke-dark); }
    .fi-modal-header .fi-modal-icon { color: inherit; }
    .fi-modal-header :has(> .fi-modal-icon) { background: linear-gradient(135deg, rgba(242, 140, 40, 0.16), rgba(45, 190, 78, 0.14), rgba(27, 184, 214, 0.16), rgba(91, 63, 196, 0.16)) !important; }
    .fi-modal-window .fi-modal-content { padding-top: 1.25rem; padding-bottom: 1.25rem; }
    .fi-modal-window .fi-modal-footer.fi-sticky { background: rgba(248, 250, 252, 0.96); backdrop-filter: blur(6px); }
    .dark .fi-modal-window .fi-modal-footer.fi-sticky { background: rgba(14, 23, 48, 0.96); }
    .fi-modal-close-btn { border-radius: 0.5rem; }
    .fi-modal-close-btn:hover { background: rgba(30, 111, 217, 0.08); }
    /* Form sections inside a modal: soft cards. */
    .fi-modal-window .fi-section { box-shadow: none; border: 1px solid rgba(148, 163, 184, 0.25); }

    .mw-workflow { display: grid; gap: 1rem; grid-template-columns: repeat(1, minmax(0, 1fr)); counter-reset: none; }
    @media (min-width: 768px) { .mw-workflow { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1280px) { .mw-workflow { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    .mw-workflow__step { display: flex; flex-direction: column; gap: 0.5rem; padding: 1rem; border-radius: 0.75rem; border: 1px solid rgba(11, 42, 111, 0.18); background: rgba(11, 42, 111, 0.04); }
    .mw-workflow__head { display: flex; align-items: center; justify-content: space-between; }
    .mw-workflow__badge { display: inline-flex; align-items: center; justify-content: center; width: 1.75rem; height: 1.75rem; border-radius: 9999px; background: #0B2A6F; color: #fff; font-weight: 700; font-size: 0.8rem; }
    .mw-workflow__icon { width: 1.25rem; height: 1.25rem; color: #0B2A6F; }
    .mw-workflow__title { font-weight: 700; font-size: 0.95rem; }
    .mw-workflow__body { flex: 1; font-size: 0.85rem; line-height: 1.45; opacity: 0.8; }
    .dark .mw-workflow__step { border-color: rgba(27, 184, 214, 0.22); background: rgba(27, 184, 214, 0.06); }
    .dark .mw-workflow__icon { color: #1BB8D6; }

    /* ---- The bell opens a dropdown under the top bar, as in the student app, not a panel from the side.
       Filament draws it as a slide-over modal (id database-notifications); only that modal is restyled. ---- */
    [data-fi-modal-id="database-notifications"] .fi-modal-close-overlay { background: transparent !important; }
    [data-fi-modal-id="database-notifications"] .fi-modal-slide-over-window {
        position: fixed; top: 4rem; right: 1rem; left: auto;
        width: min(calc(100vw - 1rem), 24rem); max-width: 24rem;
        height: auto !important; max-height: min(75vh, 36rem);
        border-radius: 0.875rem; border: 1px solid #dde4ef;
        box-shadow: 0 18px 40px -16px rgba(11, 42, 111, 0.35) !important;
        transform: none !important; transition: opacity 150ms ease !important;
    }
    .dark [data-fi-modal-id="database-notifications"] .fi-modal-slide-over-window { border-color: #26304a; box-shadow: 0 18px 40px -16px rgba(0, 0, 0, 0.6) !important; }
    @media (max-width: 640px) {
        [data-fi-modal-id="database-notifications"] .fi-modal-slide-over-window { right: 0.5rem; }
    }

    /* ---- Professional finish (2026-12-18): shape, spacing and type only. The colours above
       (white sidebar, logo gradient, navy, the page greys) stay as they are. ---- */
    .fi-header-heading { font-weight: 700; letter-spacing: -0.02em; }
    .fi-btn { border-radius: 0.625rem !important; }
    .fi-btn.fi-btn-color-primary:not(.fi-btn-outlined) { box-shadow: 0 6px 16px -10px rgba(11, 42, 111, 0.6); }
    .fi-section, .fi-ta-ctn, .fi-wi-stats-overview-stat {
        border-radius: 0.875rem !important;
        box-shadow: 0 1px 2px rgba(16, 24, 40, 0.04), 0 1px 3px rgba(16, 24, 40, 0.06) !important;
    }
    .dark .fi-section, .dark .fi-ta-ctn, .dark .fi-wi-stats-overview-stat { box-shadow: 0 1px 2px rgba(0, 0, 0, 0.3) !important; }
    .fi-section-header-heading { letter-spacing: -0.01em; }

    /* Stat cards: the icon on a soft tile in the logo's colours, a quiet label, a large number. */
    .fi-wi-stats-overview-stat { padding: 1.25rem !important; }
    a.fi-wi-stats-overview-stat:hover { transform: translateY(-2px); }
    .fi-wi-stats-overview-stat-icon {
        width: 2.25rem !important; height: 2.25rem !important; padding: 0.5rem; border-radius: 0.625rem;
        background: linear-gradient(135deg, rgba(242, 140, 40, 0.14), rgba(45, 190, 78, 0.12), rgba(27, 184, 214, 0.14), rgba(91, 63, 196, 0.14));
        stroke: url(#mw-logo-stroke);
    }
    .dark .fi-wi-stats-overview-stat-icon { stroke: url(#mw-logo-stroke-dark); }
    .fi-wi-stats-overview-stat-label { font-weight: 600; font-size: 0.78rem !important; text-transform: uppercase; letter-spacing: 0.05em; }
    .fi-wi-stats-overview-stat-value { font-size: 1.85rem !important; font-weight: 700 !important; letter-spacing: -0.02em; }
    .fi-wi-stats-overview-stat-description { font-size: 0.8rem !important; }
    /* Five cards in one row on a wide screen (Filament's own grid stops at three; getColumns() 5 breaks it). */
    @media (min-width: 1280px) { .fi-wi-stats-overview-stats-ctn { grid-template-columns: repeat(5, minmax(0, 1fr)) !important; } }
    /* Fewer than five cards fill the row instead of leaving an empty gap on the right. */
    @media (min-width: 1280px) {
        .fi-wi-stats-overview-stats-ctn:has(> :nth-child(4):last-child) { grid-template-columns: repeat(4, minmax(0, 1fr)) !important; }
        .fi-wi-stats-overview-stats-ctn:has(> :nth-child(3):last-child) { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; }
        .fi-wi-stats-overview-stats-ctn:has(> :nth-child(2):last-child) { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
    }

    /* Tables: quiet uppercase headings on a light band, a soft row hover. */
    .fi-ta-header-cell, .mw-yajra table.dataTable thead th {
        text-transform: uppercase; letter-spacing: 0.05em; font-size: 0.72rem !important; background: #f3f6fb !important;
    }
    .dark .fi-ta-header-cell, .dark .mw-yajra table.dataTable thead th { background: #0e1730 !important; }
    .fi-ta-row:hover, .mw-yajra table.dataTable tbody tr:hover { background: #f7f9fd !important; }
    .dark .fi-ta-row:hover, .dark .mw-yajra table.dataTable tbody tr:hover { background: #121c38 !important; }
    .mw-yajra td.mw-yajra-actions .fi-icon-btn { border-radius: 0.5rem; }

    /* Publishing workflow: a small lift on hover. */
    .mw-workflow__step { transition: box-shadow 150ms ease, transform 150ms ease; }
    .mw-workflow__step:hover { transform: translateY(-2px); box-shadow: 0 8px 24px -12px rgba(11, 42, 111, 0.35); }

    /* ---- Dashboard welcome card (App\Filament\Widgets\DashboardHero): white like the other cards,
       the logo line on top, a faint wash of the logo's colours. ---- */
    .mw-hero {
        position: relative; overflow: hidden; border-radius: 1rem; padding: 1.75rem; border: 1px solid #dde4ef;
        background: linear-gradient(120deg, rgba(27, 184, 214, 0.07), rgba(30, 111, 217, 0.04) 45%, rgba(91, 63, 196, 0.06)), #fff;
        box-shadow: 0 1px 2px rgba(16, 24, 40, 0.04), 0 1px 3px rgba(16, 24, 40, 0.06);
    }
    .dark .mw-hero { border-color: #26304a; background: linear-gradient(120deg, rgba(27, 184, 214, 0.08), transparent 50%, rgba(91, 63, 196, 0.08)), rgb(var(--gray-900)); }
    .mw-hero::before { content: ''; position: absolute; inset: 0 0 auto 0; height: 4px; background: var(--logo-gradient); }
    .mw-hero__top { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 1.25rem; }
    .mw-hero__date { font-size: 0.75rem; font-weight: 600; letter-spacing: 0.08em; text-transform: uppercase; color: #1e6fd9; }
    .dark .mw-hero__date { color: #1bb8d6; }
    .mw-hero__title { margin-top: 0.35rem; font-size: 1.75rem; line-height: 1.2; font-weight: 700; letter-spacing: -0.02em; color: #0b2a6f; }
    .dark .mw-hero__title { color: #fff; }
    .mw-hero__lead { margin-top: 0.35rem; font-size: 0.95rem; color: rgb(100 116 139); }
    .dark .mw-hero__lead { color: #a9b4c7; }
    .mw-hero__actions { display: flex; flex-wrap: wrap; gap: 0.5rem; }
    .mw-hero__btn {
        display: inline-flex; align-items: center; gap: 0.4rem; height: 2.5rem; padding: 0 1rem; border-radius: 0.625rem;
        font-size: 0.875rem; font-weight: 600; color: #0b2a6f; background: #fff; border: 1px solid #dde4ef;
        transition: border-color 150ms ease, transform 150ms ease, background-position 0.3s ease;
    }
    .mw-hero__btn:hover { border-color: rgba(11, 42, 111, 0.4); transform: translateY(-1px); }
    .dark .mw-hero__btn { color: #e6eaf2; background: #0e1730; border-color: #26304a; }
    .mw-hero__btn--primary, .dark .mw-hero__btn--primary {
        color: #fff; border-color: transparent; background-image: var(--logo-gradient-strong); background-size: 140% 100%;
        box-shadow: 0 6px 16px -10px rgba(11, 42, 111, 0.6);
    }
    .mw-hero__btn--primary:hover { background-position: 100% 0; border-color: transparent; }
    .mw-hero__btn-icon { width: 1rem; height: 1rem; }
    .mw-hero__figures { display: grid; gap: 0.75rem; margin-top: 1.5rem; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    @media (min-width: 1024px) { .mw-hero__figures { grid-template-columns: repeat(var(--mw-cols, 4), minmax(0, 1fr)); } }
    .mw-hero__figure { display: flex; flex-direction: column; padding: 0.9rem 1rem; border-radius: 0.75rem; background: rgba(255, 255, 255, 0.85); border: 1px solid #dde4ef; transition: border-color 150ms ease, box-shadow 150ms ease; }
    a.mw-hero__figure:hover { border-color: rgba(11, 42, 111, 0.35); box-shadow: 0 8px 24px -14px rgba(11, 42, 111, 0.4); }
    .dark .mw-hero__figure { background: #0e1730; border-color: #26304a; }
    .mw-hero__figure dt { font-size: 0.72rem; font-weight: 600; letter-spacing: 0.05em; text-transform: uppercase; color: rgb(100 116 139); }
    .mw-hero__figure dd { margin-top: 0.25rem; font-size: 1.75rem; font-weight: 700; letter-spacing: -0.02em; font-variant-numeric: tabular-nums; color: #0b2a6f; }
    .dark .mw-hero__figure dt { color: #a9b4c7; }
    .dark .mw-hero__figure dd { color: #fff; }
    .mw-hero__figure span { font-size: 0.75rem; color: rgb(148 163 184); }
    .mw-hero__waiting { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid #dde4ef; font-size: 0.85rem; }
    .dark .mw-hero__waiting { border-top-color: #26304a; }
    .mw-hero__waiting-icon { width: 1.1rem; height: 1.1rem; color: #d97706; }
    .mw-hero__waiting-label { margin-right: 0.25rem; color: rgb(71 85 105); }
    .dark .mw-hero__waiting-label { color: #a9b4c7; }
    .mw-hero__chip { display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.25rem 0.7rem; border-radius: 9999px; background: #fff7e6; border: 1px solid #fde3a7; color: #92400e; transition: background 150ms ease; }
    .mw-hero__chip:hover { background: #ffefcc; }
    .dark .mw-hero__chip { background: rgba(252, 211, 77, 0.12); border-color: rgba(252, 211, 77, 0.3); color: #fde68a; }

    /* ---- Users and billing → Visitors (App\Filament\Pages\Visitors), in the brand colours. ---- */
    .mw-visitors { display: flex; flex-direction: column; gap: 1.5rem; }
    .mw-visitors__bar { display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem 1.25rem; }
    .mw-visitors__period { display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; font-weight: 600; }
    .mw-visitors__period select { border-radius: 0.625rem; border: 1px solid #dde4ef; padding: 0.4rem 2rem 0.4rem 0.75rem; font-size: 0.875rem; background-color: #fff; }
    .dark .mw-visitors__period select { border-color: #26304a; background-color: #0e1730; color: #e6eaf2; }
    .mw-visitors__note { font-size: 0.8rem; color: rgb(100 116 139); }
    .mw-visitors__totals { display: grid; gap: 1rem; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    @media (min-width: 1024px) { .mw-visitors__totals { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    /* Sales (App\Filament\Pages\Sales): five cards, the latest sales with muted details. */
    @media (min-width: 1280px) { .mw-sales__totals { grid-template-columns: repeat(5, minmax(0, 1fr)); } }
    .mw-sales__totals .mw-visitors__total dd { font-size: 1.6rem; }
    .mw-sales__muted { display: block; font-size: 0.75rem; color: rgb(148 163 184); }
    .mw-sales__refunded { margin-left: 0.35rem; border-radius: 9999px; background: #fee2e2; padding: 0.05rem 0.45rem; font-size: 0.7rem; font-weight: 600; color: #b91c1c; }
    .mw-sales__recent td { vertical-align: top; }
    .mw-visitors__total { position: relative; overflow: hidden; display: flex; flex-direction: column; padding: 1.1rem 1.25rem; border-radius: 0.875rem; background: #fff; border: 1px solid #dde4ef; box-shadow: 0 1px 2px rgba(16, 24, 40, 0.04), 0 1px 3px rgba(16, 24, 40, 0.06); }
    .mw-visitors__total::before { content: ''; position: absolute; inset: 0 0 auto 0; height: 3px; background: var(--logo-gradient); }
    .dark .mw-visitors__total { background: rgb(var(--gray-900)); border-color: #26304a; }
    .mw-visitors__total dt { font-size: 0.75rem; font-weight: 600; letter-spacing: 0.05em; text-transform: uppercase; color: rgb(100 116 139); }
    .mw-visitors__total dd { margin-top: 0.25rem; font-size: 1.85rem; font-weight: 700; letter-spacing: -0.02em; color: #0b2a6f; font-variant-numeric: tabular-nums; }
    .dark .mw-visitors__total dd { color: #fff; }
    .mw-visitors__total span { font-size: 0.75rem; color: rgb(148 163 184); }
    .mw-visitors__chart { display: flex; align-items: flex-end; gap: 2px; height: 10rem; }
    .mw-visitors__day { flex: 1; height: 100%; display: flex; align-items: flex-end; }
    .mw-visitors__col { width: 100%; border-radius: 3px 3px 0 0; background: var(--logo-gradient-strong); background-size: 100% 100%; opacity: 0.85; }
    .mw-visitors__day:hover .mw-visitors__col { opacity: 1; }
    .mw-visitors__axis { display: flex; justify-content: space-between; margin-top: 0.5rem; font-size: 0.75rem; color: rgb(100 116 139); }
    .mw-visitors__grid { display: grid; gap: 1.5rem; grid-template-columns: minmax(0, 1fr); }
    @media (min-width: 1280px) { .mw-visitors__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .mw-visitors__scroll { overflow-x: auto; }
    .mw-visitors__table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
    .mw-visitors__table th { padding: 0.5rem 0.6rem; text-align: right; font-size: 0.7rem; font-weight: 600; letter-spacing: 0.05em; text-transform: uppercase; color: rgb(100 116 139); background: #f3f6fb; white-space: nowrap; }
    .dark .mw-visitors__table th { background: #0e1730; }
    .mw-visitors__table td { padding: 0.55rem 0.6rem; text-align: right; border-top: 1px solid #eef2fa; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .dark .mw-visitors__table td { border-top-color: #1f2a40; }
    .mw-visitors__table th:first-child, .mw-visitors__table td:first-child { text-align: left; width: 100%; white-space: normal; }
    .mw-visitors__name { display: flex; align-items: center; gap: 0.5rem; font-weight: 600; }
    .mw-visitors__code { display: inline-flex; justify-content: center; min-width: 1.9rem; padding: 0.05rem 0.3rem; border-radius: 0.375rem; font-size: 0.68rem; font-weight: 700; letter-spacing: 0.04em; color: #0b2a6f; background: #eef2fa; border: 1px solid #dde4ef; }
    .dark .mw-visitors__code { color: #e6eaf2; background: #0e1730; border-color: #26304a; }
    .mw-visitors__meter { display: block; height: 4px; margin-top: 0.35rem; border-radius: 9999px; background: #eef2fa; overflow: hidden; }
    .dark .mw-visitors__meter { background: #1f2a40; }
    .mw-visitors__meter span { display: block; height: 100%; border-radius: 9999px; background: var(--logo-gradient); }
    .mw-visitors__path { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.8rem; word-break: break-all; }
    .mw-visitors__empty { font-size: 0.875rem; color: rgb(100 116 139); }
    /* ---- Page header card and top bar (2026-12-21): the same card as the student pages' header
       (logo line on top, a soft glow of the logo colours and a dot grid on the right). Shape only. ---- */
    .fi-header { position: relative; isolation: isolate; overflow: hidden; border: 1px solid #dde4ef; border-radius: 1rem;
        background: var(--logo-gradient) top / 100% 3px no-repeat, #fff; padding: 1.25rem 1.5rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), 0 10px 30px -18px rgba(15, 23, 42, 0.18); }
    .dark .fi-header { border-color: #26304a; background: var(--logo-gradient) top / 100% 3px no-repeat, #111a2e; box-shadow: 0 10px 30px -18px rgba(0, 0, 0, 0.6); }
    .fi-header::before { content: ''; position: absolute; inset: 0; z-index: -1; pointer-events: none;
        background: radial-gradient(circle at 92% 8%, rgba(27, 184, 214, 0.12), transparent 38%), radial-gradient(circle at 100% 100%, rgba(91, 63, 196, 0.09), transparent 42%), radial-gradient(circle at 74% 0%, rgba(242, 140, 40, 0.07), transparent 30%); }
    .fi-header::after { content: ''; position: absolute; inset: 0 0 0 60%; z-index: -1; pointer-events: none;
        background-image: radial-gradient(rgba(15, 23, 42, 0.09) 1px, transparent 1.2px); background-size: 16px 16px;
        -webkit-mask-image: linear-gradient(to left, black, transparent 85%); mask-image: linear-gradient(to left, black, transparent 85%); }
    .dark .fi-header::after { background-image: radial-gradient(rgba(230, 234, 242, 0.08) 1px, transparent 1.2px); }
    @media (min-width: 768px) { .fi-header { padding: 1.5rem 1.75rem; } }
    .fi-header-heading { font-size: 1.625rem; line-height: 2rem; }
    .fi-header-subheading { max-width: 46rem; margin-top: 0.35rem; }
    .fi-header .fi-breadcrumbs { margin-bottom: 0.6rem; }
    .fi-header .fi-breadcrumbs ol { display: inline-flex; border: 1px solid #dde4ef; border-radius: 9999px; background: rgba(238, 242, 250, 0.7); padding: 0.15rem 0.75rem; }
    .dark .fi-header .fi-breadcrumbs ol { border-color: #26304a; background: rgba(14, 23, 48, 0.7); }
    .fi-topbar > nav { box-shadow: 0 6px 20px -16px rgba(15, 23, 42, 0.35) !important; backdrop-filter: saturate(1.4) blur(10px); }
    .dark .fi-topbar > nav { box-shadow: 0 6px 20px -14px rgba(0, 0, 0, 0.7) !important; }
    .mw-topbar-btn, .fi-topbar .fi-icon-btn { border-radius: 9999px; }
    .fi-topbar .fi-user-menu .fi-avatar { box-shadow: 0 0 0 2px #fff, 0 0 0 4px rgba(30, 111, 217, 0.25); }
    .dark .fi-topbar .fi-user-menu .fi-avatar { box-shadow: 0 0 0 2px #0e1730, 0 0 0 4px rgba(96, 165, 250, 0.3); }
    /* ---- Top bar in two rows (2026-12-21), like the student app: row 1 is cells split by thin lines
       (menu, search across the free width, Student app, bell, Day/Dark, name + avatar); row 2 is Back,
       Home and the breadcrumb trail with tall chevrons. Shape only; the colours stay. ---- */
    .fi-topbar > nav { padding: 0 !important; column-gap: 0 !important; align-items: stretch; }
    .fi-topbar > nav > .mw-topbar-toggle { width: 3.75rem; height: auto; flex-shrink: 0; border: 0; border-right: 1px solid #dde4ef; border-radius: 0; }
    .fi-topbar > nav > .ms-auto { flex: 1 1 auto; margin-left: 0 !important; column-gap: 0 !important; align-items: stretch; min-width: 0; }
    .fi-topbar > nav > .ms-auto > *:not(a) { display: flex; align-items: center; flex-shrink: 0; }
    .fi-topbar > nav { box-shadow: none !important; }
    .fi-topbar > nav > .ms-auto > .fi-global-search { flex: 1 1 auto; min-width: 0; margin-right: 0; }
    .fi-topbar .fi-global-search > div, .fi-topbar .fi-global-search-field { width: 100% !important; height: 100%; display: flex; align-items: center; }
    .fi-topbar .fi-global-search-field > * { width: 100%; }
    .fi-topbar .fi-global-search-field .fi-input-wrp { border-radius: 0 !important; box-shadow: none !important; --tw-ring-shadow: 0 0 #0000 !important; background: transparent !important; padding-left: 0.75rem; }
    .fi-topbar .fi-global-search-field .fi-input-wrp:focus-within { background: rgba(30, 111, 217, 0.04) !important; border-radius: 0.75rem !important; }
    .fi-topbar .fi-global-search-field input { font-size: 14px; }
    .fi-topbar > nav > .ms-auto > a.fi-btn, .fi-topbar > nav > .ms-auto > a.fi-icon-btn { height: auto; border-radius: 0 !important; box-shadow: none !important; --tw-ring-shadow: 0 0 #0000 !important; border-left: 1px solid #dde4ef; padding: 0 1.25rem; background: transparent; }
    .fi-topbar > nav > .ms-auto > div:not(.fi-global-search):not(.fi-user-menu) { width: 3.75rem; justify-content: center; border-left: 1px solid #dde4ef; }
    .fi-topbar > nav > .ms-auto > .mw-appearance { width: 3.75rem; height: auto; border: 0; border-left: 1px solid #dde4ef; border-radius: 0; }
    .fi-topbar > nav > .ms-auto > .mw-topbar-name { flex-direction: column; align-items: flex-end; justify-content: center; border-left: 1px solid #dde4ef; padding: 0 0.75rem 0 1.25rem; line-height: 1.15; text-align: right; }
    .mw-topbar-name__name { font-size: 0.875rem; font-weight: 600; color: rgb(15 23 42); max-width: 12rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .mw-topbar-name__role { font-size: 0.75rem; color: rgb(100 116 139); }
    .dark .mw-topbar-name__name { color: #e6eaf2; }
    .fi-topbar > nav > .ms-auto > .fi-user-menu { padding: 0 1.25rem 0 0; }
    .fi-topbar > nav > .ms-auto > .mw-appearance:hover, .fi-topbar > nav > .mw-topbar-toggle:hover, .fi-topbar > nav > .ms-auto > a.fi-btn:hover,
    .fi-topbar > nav > .ms-auto > div:not(.fi-global-search):not(.fi-user-menu):hover, .fi-topbar > nav > .ms-auto > .mw-topbar-name:hover { background: rgba(30, 111, 217, 0.05); }
    .dark .fi-topbar > nav > .mw-topbar-toggle, .dark .fi-topbar > nav > .ms-auto > a.fi-btn, .dark .fi-topbar > nav > .ms-auto > a.fi-icon-btn,
    .dark .fi-topbar > nav > .ms-auto > div:not(.fi-global-search):not(.fi-user-menu), .dark .fi-topbar > nav > .ms-auto > .mw-appearance,
    .dark .fi-topbar > nav > .ms-auto > .mw-topbar-name { border-color: #26304a; }
    @media (max-width: 767px) {
        .fi-topbar > nav > .mw-topbar-toggle { width: 3.5rem; }
        .fi-topbar > nav > .ms-auto > div:not(.fi-global-search):not(.fi-user-menu), .fi-topbar > nav > .ms-auto > .mw-appearance { width: 3.25rem; }
        .fi-topbar > nav > .ms-auto > .mw-topbar-name { display: none; }
        .fi-topbar > nav > .ms-auto > .fi-user-menu { padding: 0 0.75rem; border-left: 1px solid #dde4ef; }
        .fi-topbar > nav > .ms-auto > a.fi-btn, .fi-topbar > nav > .ms-auto > a.fi-icon-btn { padding: 0 0.85rem; }
    }
    /* Row 2. It stays under row 1 while the page scrolls. */
    .mw-admin-subbar { position: sticky; top: 3.5rem; z-index: 29; display: flex; align-items: stretch; height: 2.25rem; border-bottom: 1px solid #dde4ef; background: rgba(255, 255, 255, 0.92); backdrop-filter: saturate(1.4) blur(10px); font-size: 0.875rem; color: rgb(100 116 139); box-shadow: 0 6px 20px -18px rgba(15, 23, 42, 0.4); }
    .dark .mw-admin-subbar { border-bottom-color: #26304a; background: rgba(14, 23, 48, 0.92); color: #a9b4c7; }
    .mw-admin-subbar__back { display: inline-flex; align-items: center; gap: 0.4rem; padding: 0 1rem; border-right: 1px solid #dde4ef; font-weight: 500; transition: background 150ms ease, color 150ms ease; }
    .mw-admin-subbar__back[hidden] { display: none; }
    .dark .mw-admin-subbar__back { border-right-color: #26304a; }
    .mw-admin-subbar__back:hover { background: #f3f6fb; color: rgb(15 23 42); }
    .dark .mw-admin-subbar__back:hover { background: #111a2e; color: #e6eaf2; }
    /* Seasonal themes on/off switch on the right of the breadcrumb bar. */
    .mw-season-switch { display: flex; align-items: center; margin-left: auto; padding: 0 1rem; border-left: 1px solid #dde4ef; }
    .dark .mw-season-switch { border-left-color: #26304a; }
    .mw-season-switch__button { display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.8125rem; font-weight: 500; color: rgb(100 116 139); }
    .mw-season-switch__button:hover { color: rgb(15 23 42); }
    .dark .mw-season-switch__button:hover { color: #e6eaf2; }
    .mw-season-switch__button[disabled] { opacity: 0.6; }
    .mw-season-switch__icon { width: 1rem; height: 1rem; }
    /* ON / OFF in a pill with the logo gradient as its border, no fill colour. */
    .mw-season-switch__state { min-width: 2.75rem; padding: 0.1rem 0.6rem; border: 1.5px solid transparent; border-radius: 9999px; text-align: center; font-size: 0.7rem; font-weight: 700; letter-spacing: 0.06em; color: rgb(15 23 42); background: linear-gradient(#fff, #fff) padding-box, var(--logo-gradient) border-box; }
    .dark .mw-season-switch__state { color: #e6eaf2; background: linear-gradient(#0e1730, #0e1730) padding-box, var(--logo-gradient) border-box; }
    .mw-season-switch__button[aria-checked="false"] .mw-season-switch__state { color: rgb(100 116 139); }
    @media (max-width: 639px) { .mw-season-switch__label { display: none; } }
    .mw-admin-subbar__trail { display: flex; align-items: stretch; min-width: 0; flex: 1 1 auto; }
    .mw-admin-subbar__trail > li { display: flex; align-items: stretch; flex-shrink: 0; white-space: nowrap; }
    .mw-admin-subbar__trail > li:last-child { flex-shrink: 1; min-width: 0; }
    .mw-admin-subbar__link { display: inline-flex; align-items: center; padding: 0 0.85rem; font-weight: 500; min-width: 0; transition: color 150ms ease; }
    .mw-admin-subbar__trail > li:first-child .mw-admin-subbar__link { padding: 0 1rem; }
    a.mw-admin-subbar__link:hover { color: rgb(15 23 42); }
    .dark a.mw-admin-subbar__link:hover { color: #e6eaf2; }
    .mw-admin-subbar__link.is-current { font-weight: 600; color: #1e6fd9; }
    .dark .mw-admin-subbar__link.is-current { color: #60a5fa; }
    .mw-admin-subbar__link.is-current > span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .mw-admin-subbar__chevron { width: 0.75rem; height: 100%; flex-shrink: 0; fill: none; stroke: #dde4ef; stroke-width: 1.25; }
    .dark .mw-admin-subbar__chevron { stroke: #26304a; }
    /* The trail now lives in row 2, so the header card drops its own copy once row 2 is filled. */
    body:has(.mw-admin-subbar[data-ready]) .fi-header .fi-breadcrumbs { display: none; }
    /* The page fades in softly. */
    /* Opacity only and no fill: a transform (or a filled animation) on .fi-main would make it the frame of every
       modal inside it (the Yajra list pages render their action modals there), so a modal would open inside the
       main column, under the sidebar and top bar, without its own scrolling (2026-12-21). */
    @keyframes mw-page-in { from { opacity: 0; } to { opacity: 1; } }
    .fi-main { animation: mw-page-in 200ms ease-out; }
    @media (prefers-reduced-motion: reduce) { .fi-main { animation: none; } }
    /* Table toolbar: "per page" and Search in the same soft, rounded shape as the rest of the panel. */
    .mw-yajra .dt-input { height: 2.5rem; border: 1px solid #dde4ef !important; border-radius: 0.625rem !important; background: #fff; padding: 0 0.75rem; font-size: 0.875rem; transition: border-color 150ms ease, box-shadow 150ms ease; }
    .mw-yajra .dt-search .dt-input { min-width: 16rem; padding-left: 2.25rem; background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='m20 20-3.5-3.5'/%3E%3C/svg%3E") no-repeat 0.75rem center / 1rem; }
    .mw-yajra .dt-input:focus { outline: none; border-color: #1e6fd9 !important; box-shadow: 0 0 0 3px rgba(30, 111, 217, 0.15); }
    .dark .mw-yajra .dt-input { border-color: #26304a !important; background-color: #0e1730; color: #e6eaf2; }
    .mw-yajra tbody tr { transition: background-color 120ms ease; }
    /* Sidebar groups: a quiet heading with a chevron that points right when closed and down when open. */
    .fi-sidebar-group { row-gap: 0.15rem !important; }
    .fi-sidebar-group-button { padding-top: 0.55rem !important; padding-bottom: 0.35rem !important; }
    .fi-sidebar-group-label { font-size: 0.68rem; color: rgb(100 116 139); }
    .fi-sidebar-group-collapse-button { transition: transform 200ms ease; transform: rotate(180deg); }
    .fi-sidebar-group-collapse-button.-rotate-180 { transform: rotate(90deg); }
    .fi-sidebar-group-collapse-button svg { width: 1rem; height: 1rem; color: rgb(148 163 184); }
    /* The menu scrolls smoothly; its scrollbar shows only while the pointer is over it. */
    .fi-sidebar-nav { scroll-behavior: smooth; scrollbar-color: transparent transparent; }
    .fi-sidebar-nav:hover { scrollbar-color: #dde4ef transparent; }
    .dark .fi-sidebar-nav:hover { scrollbar-color: #26304a transparent; }
    .fi-sidebar-nav::-webkit-scrollbar-thumb { background: transparent; }
    .fi-sidebar-nav:hover::-webkit-scrollbar-thumb { background: #dde4ef; }
    .dark .fi-sidebar-nav:hover::-webkit-scrollbar-thumb { background: #26304a; }
    .fi-sidebar-nav-groups { row-gap: 0.5rem !important; margin-left: 0 !important; margin-right: 0 !important; }
    .fi-sidebar-group-items { row-gap: 0.125rem !important; }
    .fi-sidebar-item-icon { width: 1.25rem !important; height: 1.25rem !important; }
    .dark .mw-yajra .dt-search .dt-input { background: #0e1730 url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='m20 20-3.5-3.5'/%3E%3C/svg%3E") no-repeat 0.75rem center / 1rem !important; }
    /* ---- Sidebar like a business app (2026-12-21): no line under the logo, room below it, darker
       menu text, and the current page as a light blue row with blue text and a thin logo-colour bar
       on its left (instead of the full gradient fill). ---- */
    .fi-sidebar-header, .dark .fi-sidebar-header { border-bottom-color: transparent !important; }
    .fi-sidebar-nav { padding-top: 1rem !important; }
    .fi-sidebar .fi-sidebar-item-label { color: #334155; font-weight: 600; }
    .dark .fi-sidebar .fi-sidebar-item-label { color: #d6dceb; }
    .fi-sidebar .fi-sidebar-group-label { color: #475569; font-weight: 600; }
    .dark .fi-sidebar .fi-sidebar-group-label { color: #94a3b8; }
    .fi-sidebar .fi-sidebar-item a:hover .fi-sidebar-item-label { color: #1d4ed8; }
    .dark .fi-sidebar .fi-sidebar-item a:hover .fi-sidebar-item-label { color: #93c5fd; }
    .fi-sidebar .fi-sidebar-item-active > a, .fi-sidebar .fi-sidebar-item-active > button {
        position: relative; background-image: none !important; background-color: rgba(30, 111, 217, 0.09) !important; filter: none !important; }
    .dark .fi-sidebar .fi-sidebar-item-active > a, .dark .fi-sidebar .fi-sidebar-item-active > button { background-color: rgba(96, 165, 250, 0.12) !important; }
    .fi-sidebar .fi-sidebar-item-active > a::before { content: ''; position: absolute; left: 0; top: 0.4rem; bottom: 0.4rem; width: 3px; border-radius: 9999px;
        background: linear-gradient(180deg, #f28c28, #f5c518, #2dbe4e, #1bb8d6, #1e6fd9, #5b3fc4); }
    .fi-sidebar .fi-sidebar-item-active .fi-sidebar-item-label { color: #1d4ed8 !important; font-weight: 700; }
    .dark .fi-sidebar .fi-sidebar-item-active .fi-sidebar-item-label { color: #93c5fd !important; }
    .fi-sidebar .fi-sidebar-item-active .fi-sidebar-item-icon { color: #1d4ed8 !important; stroke: url(#mw-logo-stroke); }
    .dark .fi-sidebar .fi-sidebar-item-active .fi-sidebar-item-icon { color: #93c5fd !important; stroke: url(#mw-logo-stroke-dark); }
    /* The menu sits centred under the logo: the same room on both sides (the scrollbar's room is kept on
       both edges), and it starts a little below the logo row. */
    .fi-sidebar-nav { padding: 1rem 0.75rem 1.25rem !important; scrollbar-gutter: stable both-edges !important; }
    .fi-sidebar-group-button { padding-left: 0.5rem !important; padding-right: 0.5rem !important; }
    /* The logo's left edge lines up with the menu icons below it. */
    /* A little room above and below the logo (80px row, 64px logo). */
    .fi-sidebar-header { height: 5rem !important; min-height: 5rem !important; }
    .fi-sidebar-header { justify-content: flex-start !important; padding-left: var(--mw-menu-icon-x, 1.875rem) !important; padding-right: 0.75rem !important; }
    /* Student app link in the top bar: large icon, small label, a cell like the others. */
    .fi-topbar > nav > .ms-auto > a.mw-student-app-link { display: flex; align-items: center; gap: 0.45rem; flex-shrink: 0; padding: 0 1.1rem; border-left: 1px solid #dde4ef; color: #334155; transition: background 150ms ease, color 150ms ease; }
    .fi-topbar > nav > .ms-auto > a.mw-student-app-link:hover { background: rgba(30, 111, 217, 0.06); color: #1d4ed8; }
    .dark .fi-topbar > nav > .ms-auto > a.mw-student-app-link { border-left-color: #26304a; color: #d6dceb; }
    .mw-student-app-icon { width: 1.375rem; height: 1.375rem; }
    .mw-student-app-label { font-size: 12px; font-weight: 600; line-height: 1; white-space: nowrap; }
    @media (max-width: 639px) { .mw-student-app-label { display: none; } .fi-topbar > nav > .ms-auto > a.mw-student-app-link { padding: 0 0.85rem; } }
    /* A hand cursor on everything that can be clicked; disabled controls show "not allowed". */
    a[href], button:not(:disabled), [role='button']:not([aria-disabled='true']), [role='menuitem'], [role='option'],
    [role='tab'], [role='switch'], [role='checkbox'], summary, select, label[for],
    input[type='checkbox'], input[type='radio'], input[type='file'], .fi-ta-sort-btn, table.dataTable th.dt-orderable-asc, table.dataTable th.dt-orderable-desc {
        cursor: pointer;
    }
    button:disabled, input:disabled, select:disabled, [aria-disabled='true'] {
        cursor: not-allowed;
    }
    /* The closed (icon-only) sidebar on desktop: logo mark and every icon centred, the same room on both sides. */
    @media (min-width: 1024px) {
        /* 64px wide like the student app's closed sidebar; the logo mark replaces Filament's expand arrow
           (the top bar's menu button opens the sidebar). */
        .fi-sidebar:not(.fi-sidebar-open) { width: 4rem !important; }
        .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-header { justify-content: center !important; padding-left: 0 !important; padding-right: 0 !important;
            background: #fff url('/brand/mrcp-world-mark.trim.png') no-repeat center / 2.25rem auto !important; }
        .dark .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-header { background-color: #0e1730 !important; }
        .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-header .fi-icon-btn { display: none !important; }
        .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-nav { padding-left: 0 !important; padding-right: 0 !important; scrollbar-gutter: auto !important; scrollbar-width: none; }
        .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-nav::-webkit-scrollbar { display: none; }
        .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-nav-groups,
        .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-group,
        .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-group-items { margin-left: 0 !important; margin-right: 0 !important; align-items: center; }
        .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-item { display: flex; justify-content: center; }
        .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-item > a,
        .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-item > button,
        .fi-sidebar:not(.fi-sidebar-open) .fi-sidebar-group-button { justify-content: center; padding-left: 0.6rem !important; padding-right: 0.6rem !important; }
    }
</style>
