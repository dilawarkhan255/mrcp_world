{{-- Top-bar link to the student app (AdminPanelProvider): a large icon with a small label (label from the sm breakpoint). --}}
<a href="{{ url('/dashboard') }}" class="mw-student-app-link" title="Open the student app">
    <x-filament::icon icon="heroicon-o-academic-cap" class="mw-student-app-icon" />
    <span class="mw-student-app-label">Student app</span>
</a>
