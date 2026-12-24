@php
    $statusKey = $statusKey ?? 'break_even';
    $label = $label ?? 'Break-even';
@endphp
<span @class([
    'style-profit-status',
    'style-profit-status--profit' => $statusKey === 'profit',
    'style-profit-status--loss' => $statusKey === 'loss',
    'style-profit-status--break-even' => $statusKey === 'break_even',
])>{{ $label }}</span>