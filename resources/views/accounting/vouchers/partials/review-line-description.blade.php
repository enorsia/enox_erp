@props(['text' => ''])

@php
    $text = trim((string) $text);
    $collapseAfter = 320;
    $isLong = $text !== '' && mb_strlen($text) > $collapseAfter;
@endphp

@if ($text !== '')
    <div class="voucher-line-desc-review" @if ($isLong) x-data="{ open: false }" @endif>
        <span class="voucher-line-desc-review__label">Description</span>
        @if ($isLong)
            <p x-show="!open" x-cloak class="voucher-line-desc-review__text line-clamp-4">{{ $text }}</p>
            <p x-show="open" x-cloak class="voucher-line-desc-review__text">{{ $text }}</p>
            <button type="button"
                class="voucher-line-desc-review__toggle"
                @click="open = !open"
                x-text="open ? 'Show less' : 'Show full description'"></button>
        @else
            <p class="voucher-line-desc-review__text">{{ $text }}</p>
        @endif
    </div>
@endif