<span>
    @if ($compact)
        <button type="button" wire:click="toggle" wire:loading.attr="disabled"
            class="shop-icon-button" aria-pressed="{{ $saved ? 'true' : 'false' }}"
            aria-label="{{ $saved ? __('Remove :name from saved items', ['name' => $product->name]) : __('Save :name for later', ['name' => $product->name]) }}"
            title="{{ $saved ? __('Saved') : __('Save for later') }}">
            <svg viewBox="0 0 24 24" fill="{{ $saved ? 'currentColor' : 'none' }}" aria-hidden="true"><path d="M12 20.5C7 16.5 3.5 13.3 3.5 9.6A4.6 4.6 0 0 1 8.1 5c1.6 0 3 .8 3.9 2A4.6 4.6 0 0 1 15.9 5a4.6 4.6 0 0 1 4.6 4.6c0 3.7-3.5 6.9-8.5 10.9Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
        </button>
    @else
        <button type="button" wire:click="toggle" wire:loading.attr="disabled"
            class="btn btn-secondary" aria-pressed="{{ $saved ? 'true' : 'false' }}">
            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="{{ $saved ? 'currentColor' : 'none' }}" aria-hidden="true"><path d="M12 20.5C7 16.5 3.5 13.3 3.5 9.6A4.6 4.6 0 0 1 8.1 5c1.6 0 3 .8 3.9 2A4.6 4.6 0 0 1 15.9 5a4.6 4.6 0 0 1 4.6 4.6c0 3.7-3.5 6.9-8.5 10.9Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
            {{ $saved ? __('Saved') : __('Save for later') }}
        </button>
    @endif
</span>
