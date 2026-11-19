{{-- Top-bar button to the student app (AdminPanelProvider); the label shows from the sm breakpoint, icon only below. --}}
<x-filament::button
    tag="a"
    :href="url('/dashboard')"
    icon="heroicon-o-academic-cap"
    color="gray"
    size="sm"
    outlined
    labeled-from="sm"
    tooltip="Open the student app"
>
    Student app
</x-filament::button>
