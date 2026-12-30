<span>
    @if ($compact)
        <button type="button" wire:click="toggle" wire:loading.attr="disabled"
            class="shop-icon-button" aria-pressed="{{ $inCompare ? 'true' : 'false' }}"
            aria-label="{{ $inCompare ? __('Remove :name from compare', ['name' => $product->name]) : __('Add :name to compare', ['name' => $product->name]) }}"
            title="{{ $inCompare ? __('In compare') : __('Compare') }}">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M8 3v18M8 7 4.5 10.5M8 7l3.5 3.5M16 21V3M16 17l3.5-3.5M16 17l-3.5-3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
    @else
        <button type="button" wire:click="toggle" wire:loading.attr="disabled"
            class="btn btn-secondary" aria-pressed="{{ $inCompare ? 'true' : 'false' }}">
            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" aria-hidden="true"><path d="M8 3v18M8 7 4.5 10.5M8 7l3.5 3.5M16 21V3M16 17l3.5-3.5M16 17l-3.5-3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            {{ $inCompare ? __('In compare') : __('Add to compare') }}
        </button>
    @endif
    @error('compare') <span class="mt-2 block text-sm text-red-600" role="alert">{{ $message }}</span> @enderror
</span>
