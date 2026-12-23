<div class="mw-season-switch">
    <button type="button" role="switch" aria-checked="{{ $on ? 'true' : 'false' }}" wire:click="toggle" wire:loading.attr="disabled"
            class="mw-season-switch__button {{ $on ? 'is-on' : 'is-off' }}"
            x-tooltip.raw="{{ $on ? 'Seasonal themes are ON: click to turn them off' : 'Seasonal themes are OFF: click to turn them on' }}">
        <x-filament::icon icon="heroicon-o-sparkles" class="mw-season-switch__icon" />
        <span class="mw-season-switch__label">Seasonal theme</span>
        <span class="mw-season-switch__track" aria-hidden="true"><span class="mw-season-switch__knob"></span></span>
    </button>
</div>
