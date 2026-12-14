@php
    $map = [
        'verified' => ['label' => 'Verified', 'class' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'dot' => 'bg-emerald-500'],
        'unverified' => ['label' => 'Unverified', 'class' => 'bg-gray-50 text-gray-600 ring-gray-500/20', 'dot' => 'bg-gray-400'],
        'tampered' => ['label' => 'Tampered', 'class' => 'bg-red-50 text-red-700 ring-red-600/20', 'dot' => 'bg-red-500'],
        'missing' => ['label' => 'Missing', 'class' => 'bg-amber-50 text-amber-800 ring-amber-600/20', 'dot' => 'bg-amber-500'],
    ];

    $state = $map[$status] ?? $map['unverified'];
@endphp

<span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $state['class'] }}">
    <span class="h-1.5 w-1.5 rounded-full {{ $state['dot'] }}"></span>
    {{ $state['label'] }}
</span>
