@props(['label', 'tone' => 'slate'])

@php
    $tones = [
        'blue' => 'bg-blue-100 text-blue-700 ring-blue-600/20',
        'emerald' => 'bg-emerald-100 text-emerald-700 ring-emerald-600/20',
        'green' => 'bg-green-100 text-green-700 ring-green-600/20',
        'yellow' => 'bg-yellow-100 text-yellow-800 ring-yellow-600/20',
        'orange' => 'bg-orange-100 text-orange-700 ring-orange-600/20',
        'red' => 'bg-red-100 text-red-700 ring-red-600/20',
        'slate' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset '.($tones[$tone] ?? $tones['slate'])]) }}>
    {{ $label }}
</span>
