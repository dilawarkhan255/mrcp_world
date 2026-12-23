<div class="mw-season-switch">
    <button type="button" role="switch" aria-checked="{{ $on ? 'true' : 'false' }}" aria-label="Seasonal theme" wire:click="toggle" wire:loading.attr="disabled"
            class="mw-season-switch__button" x-tooltip.raw="{{ $on ? 'Turn off' : 'Turn on' }}">
        <x-filament::icon icon="heroicon-o-sparkles" class="mw-season-switch__icon" />
        <span class="mw-season-switch__label">Seasonal theme</span>
        <span class="mw-season-switch__state">{{ $on ? 'ON' : 'OFF' }}</span>
    </button>
</div>
