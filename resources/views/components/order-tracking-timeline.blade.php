@props(['order'])

<section class="card p-6" aria-labelledby="tracking-title">
    <h2 id="tracking-title" class="text-lg font-semibold text-slate-950">{{ __('Track your order') }}</h2>

    <ol class="mt-6 space-y-0">
        @foreach ($order->trackingSteps() as $step)
            <li wire:key="tracking-{{ $step['key'] }}" class="relative flex gap-4 pb-7 last:pb-0">
                @unless ($loop->last)
                    <span aria-hidden="true" @class([
                        'absolute top-8 bottom-0 start-[15px] w-0.5',
                        'bg-brand-600' => in_array($step['state'], ['done', 'current'], true),
                        'bg-slate-200' => ! in_array($step['state'], ['done', 'current'], true),
                    ])></span>
                @endunless

                <span aria-hidden="true" @class([
                    'relative z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-bold',
                    'bg-brand-700 text-white' => $step['state'] === 'done',
                    'bg-brand-50 text-brand-800 ring-2 ring-brand-600' => $step['state'] === 'current',
                    'bg-slate-100 text-slate-400' => $step['state'] === 'upcoming',
                    'bg-red-600 text-white' => $step['state'] === 'cancelled',
                ])>
                    @if ($step['state'] === 'done')
                        ✓
                    @elseif ($step['state'] === 'cancelled')
                        ✕
                    @else
                        {{ $loop->iteration }}
                    @endif
                </span>

                <div class="min-w-0 pt-1">
                    <p @class([
                        'font-semibold',
                        'text-slate-950' => $step['state'] !== 'upcoming',
                        'text-slate-400' => $step['state'] === 'upcoming',
                        'text-red-700' => $step['state'] === 'cancelled',
                    ])>
                        {{ $step['label'] }}
                        @if ($step['state'] === 'current')
                            <span class="badge badge-brand ms-2">{{ __('In progress') }}</span>
                        @endif
                    </p>
                    <p class="mt-0.5 text-sm leading-6 text-slate-500">{{ $step['description'] }}</p>
                    @if ($step['at'])
                        <p class="mt-0.5 text-xs font-medium text-slate-400">{{ $step['at']->translatedFormat('M j, Y, g:i a') }}</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
</section>
