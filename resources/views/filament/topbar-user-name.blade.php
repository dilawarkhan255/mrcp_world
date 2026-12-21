{{-- The signed-in name and role next to the avatar in the admin top bar (like the student app);
     a click opens the account menu. --}}
@php($user = auth()->user())
@if ($user)
    <button type="button" class="mw-topbar-name"
        onclick="const t = this.nextElementSibling?.querySelector('.fi-dropdown-trigger'); if (t) setTimeout(() => t.click())">
        <span class="mw-topbar-name__name">{{ $user->name }}</span>
        <span class="mw-topbar-name__role">{{ \Illuminate\Support\Str::headline($user->getRoleNames()->first() ?? 'Staff') }}</span>
    </button>
@endif
