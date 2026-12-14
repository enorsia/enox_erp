@php
    $badge = match ($status) {
        'open' => 'badge-green',
        'closed' => 'badge-amber',
        'locked' => 'badge-red',
        default => 'badge-blue',
    };
@endphp
<span class="badge-custom {{ $badge }} text-[10px] capitalize">{{ $status }}</span>