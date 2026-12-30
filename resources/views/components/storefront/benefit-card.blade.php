@props(['benefit'])

<div class="shop-benefit-card">
    @switch($benefit['icon'])
        @case('truck')
            <svg viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="M3 8h17v15H3zM20 13h5l4 5v5h-9z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="9" cy="25" r="3" fill="white" stroke="currentColor" stroke-width="2"/><circle cx="24" cy="25" r="3" fill="white" stroke="currentColor" stroke-width="2"/></svg>
            @break
        @case('shield-check')
            <svg viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="M16 3 27 7v8c0 7-4.7 11.5-11 14-6.3-2.5-11-7-11-14V7l11-4Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="m10.5 15.5 3.5 3.5 7-7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            @break
        @case('store')
            <svg viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="M5 13h22v15H5zM3 13l3-8h20l3 8" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M12 28V18h8v10M3 13c0 3 5 4 7 0 2 4 7 3 8 0 2 4 7 3 11 0" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
            @break
        @default
            <svg viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="M26 12a11 11 0 0 0-19-5L4 10M4 4v6h6M6 20a11 11 0 0 0 19 5l3-3M28 28v-6h-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    @endswitch
    <h3>{{ __($benefit['title']) }}</h3>
    <p>{{ __($benefit['description']) }}</p>
</div>
