@php
    $path = $account->tree_path ?? $account->account_name;
    $segments = $path !== '' ? explode(' > ', $path) : [$account->account_name];
    $leaf = array_pop($segments);
    $ancestors = $segments;
@endphp

<div class="min-w-0">
    <p class="text-[14px] font-semibold text-slate-800 dark:text-slate-100 leading-tight">
        {{ $leaf }}
    </p>
    @if (count($ancestors) > 0)
        <p class="mt-1 text-[12px] leading-relaxed text-slate-400 dark:text-slate-500 line-clamp-2"
            title="{{ implode(' › ', $ancestors) }}">
            {{ implode(' › ', $ancestors) }}
        </p>
    @endif
</div>