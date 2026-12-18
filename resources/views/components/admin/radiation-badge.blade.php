@props(['code'])

{{-- 0 — baholanmagan, 1 — me'yorda, 2 — ogohlantirish, 3 va 4 — xavf --}}
@php
    $tone = [1 => 'success', 2 => 'warning', 3 => 'danger', 4 => 'danger'][$code] ?? 'secondary';
@endphp
<span {{ $attributes->class(['badge rounded-pill', "bg-{$tone}-subtle", "text-{$tone}-emphasis"]) }}>{{ $slot }}</span>
