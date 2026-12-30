@props(['status'])

<span @class([
    'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
    'bg-amber-50 text-amber-700' => $status->value === 'pending',
    'bg-sky-50 text-sky-700' => $status->value === 'confirmed',
    'bg-violet-50 text-violet-700' => $status->value === 'shipped',
    'bg-emerald-50 text-emerald-700' => $status->value === 'delivered',
    'bg-red-50 text-red-700' => $status->value === 'cancelled',
])>{{ $status->label() }}</span>
