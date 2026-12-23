{{-- Row 2 of the admin top bar (like the student app): Back, Home and the page's breadcrumb trail
     with tall chevrons. The trail is copied from the page header's breadcrumbs once the page has
     loaded; only then are those hidden (admin-styles.blade.php), so without the script nothing is lost. --}}
<nav class="mw-admin-subbar" aria-label="Breadcrumb">
    <button type="button" class="mw-admin-subbar__back" hidden
        onclick="window.history.length > 1 ? window.history.back() : (window.location.href = @js(\App\Filament\Pages\Dashboard::getUrl()))">
        <x-filament::icon icon="heroicon-m-arrow-left" class="h-4 w-4" />Back
    </button>
    <ol class="mw-admin-subbar__trail">
        <li>
            <a href="{{ \App\Filament\Pages\Dashboard::getUrl() }}" class="mw-admin-subbar__link" aria-label="Dashboard">
                <x-filament::icon icon="heroicon-o-home" class="h-4 w-4" />
            </a>
        </li>
    </ol>
    @if (auth()->user()?->can('system.settings.manage'))
        @livewire(\App\Livewire\SeasonalSwitch::class)
    @endif
</nav>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const bar = document.querySelector('.mw-admin-subbar');
        if (!bar) return;
        const trail = bar.querySelector('.mw-admin-subbar__trail');
        const chevron = '<svg class="mw-admin-subbar__chevron" viewBox="0 0 12 40" preserveAspectRatio="none" aria-hidden="true"><path d="M1 0 L11 20 L1 40" /></svg>';
        const links = [...document.querySelectorAll('.fi-header .fi-breadcrumbs a')];
        const heading = document.querySelector('.fi-header-heading');
        const items = links.map((a) => ({ title: a.textContent.trim(), href: a.getAttribute('href') }));
        // The page's own title ends the trail, as the current page.
        const current = heading ? heading.textContent.trim() : (items.length ? items.pop().title : 'Dashboard');
        if (items.length && items[items.length - 1].title === current) items.pop();
        const add = (html) => { const li = document.createElement('li'); li.innerHTML = chevron + html; trail.appendChild(li); };
        const esc = (text) => text.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
        items.forEach((item) => add('<a class="mw-admin-subbar__link" href="' + esc(item.href || '#') + '">' + esc(item.title) + '</a>'));
        add('<span class="mw-admin-subbar__link is-current" aria-current="page" title="' + esc(current) + '"><span>' + esc(current) + '</span></span>');
        bar.querySelector('.mw-admin-subbar__back').hidden = !heading;
        bar.dataset.ready = '1';
    });
</script>
