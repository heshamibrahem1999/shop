<div {{ $attributes->class(['flex items-center gap-1']) }} role="group" aria-label="{{ __('Switch language') }}">
    @foreach (['en' => 'English', 'ar' => 'العربية'] as $code => $label)
        <form method="POST" action="{{ route('locale.update', $code) }}">
            @csrf
            <button type="submit" lang="{{ $code }}" hreflang="{{ $code }}"
                @if (app()->getLocale() === $code) aria-current="true" @endif
                class="rounded-full px-2.5 py-1 text-xs font-bold transition {{ app()->getLocale() === $code ? 'bg-brand-700 text-white' : 'text-slate-600 hover:bg-brand-50 hover:text-brand-800' }}">
                {{ $label }}
            </button>
        </form>
    @endforeach
</div>
