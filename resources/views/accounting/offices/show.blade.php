@extends('layouts.app')

@section('title', 'Office — ' . $office->name)

@section('content')
    @php
        $isRoot = $office->parent_id === null;
        $currencyColors = [
            'GBP' => ['ring' => 'ring-blue-200 dark:ring-blue-800/50', 'bg' => 'bg-blue-50 dark:bg-blue-900/20', 'text' => 'text-blue-600 dark:text-blue-400', 'badge' => 'badge-blue'],
            'BDT' => ['ring' => 'ring-amber-200 dark:ring-amber-800/50', 'bg' => 'bg-amber-50 dark:bg-amber-900/20', 'text' => 'text-amber-600 dark:text-amber-400', 'badge' => 'badge-orange'],
        ];
        $cur = $currencyColors[$office->currency] ?? ['ring' => 'ring-slate-200', 'bg' => 'bg-slate-50 dark:bg-slate-800', 'text' => 'text-slate-600', 'badge' => 'badge-blue'];
    @endphp

    <div class="max-w-5xl mx-auto px-5 py-6 pb-28">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-1.5 flex-wrap mb-4 text-[12px]">
            <a href="{{ route('admin.accounting.offices.index') }}"
               class="text-slate-400 dark:text-slate-500 hover:text-accent-500 transition-colors">
                Offices
            </a>
            @foreach ($breadcrumbs as $ancestor)
                <svg class="w-3 h-3 text-slate-300 dark:text-slate-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
                </svg>
                <a href="{{ route('admin.accounting.offices.show', $ancestor) }}"
                   class="text-slate-400 dark:text-slate-500 hover:text-accent-500 transition-colors truncate max-w-[180px]">
                    {{ $ancestor->name }}
                </a>
            @endforeach
            <svg class="w-3 h-3 text-slate-300 dark:text-slate-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
            </svg>
            <span class="text-slate-600 dark:text-slate-300 font-medium truncate max-w-[200px]">{{ $office->name }}</span>
        </nav>

        {{-- Header --}}
        <div class="flex items-start justify-between mb-6 flex-wrap gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-12 h-12 rounded-xl {{ $isRoot ? 'bg-accent-50 dark:bg-accent-900/30 ring-2 ring-accent-200/80 dark:ring-accent-700/40' : 'bg-emerald-50 dark:bg-emerald-900/20 ring-2 ' . $cur['ring'] }} flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6 {{ $isRoot ? 'text-accent-500' : $cur['text'] }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M2.25 21h19.5M3.75 9v12m16.5-12v12M5.25 5.25h13.5a1.5 1.5 0 011.5 1.5v1.5H3.75V6.75a1.5 1.5 0 011.5-1.5z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <h1 class="text-xl font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $office->name }}</h1>
                    <div class="flex flex-wrap items-center gap-2 mt-1.5">
                        <span class="badge-custom badge-blue font-mono text-[10px]">{{ $office->code }}</span>
                        <span class="badge-custom {{ $cur['badge'] }} text-[10px]">{{ $office->currency }}</span>
                        <span class="badge-custom badge-teal text-[10px]">{{ $office->country_code }}</span>
                        @if ($office->isSystem())
                            <span class="badge-custom badge-purple text-[10px]">System</span>
                        @else
                            <span class="badge-custom badge-green text-[10px]">Custom</span>
                        @endif
                        @if ($isRoot)
                            <span class="badge-custom badge-blue text-[10px]">Root</span>
                        @else
                            <span class="badge-custom badge-teal text-[10px]">Child</span>
                        @endif
                        @if ($office->children->isNotEmpty())
                            <span class="text-[11px] text-slate-400 dark:text-slate-500">
                                {{ $office->children->count() }} {{ Str::plural('child office', $office->children->count()) }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[1fr_300px] gap-5">

            {{-- Left --}}
            <div class="space-y-5">

                <div class="section-card">
                    <div class="section-title">
                        <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Office information
                    </div>
                    <p class="section-desc">Core identifiers used across the accounting module.</p>

                    <div class="divide-y divide-slate-100 dark:divide-slate-700/60 mt-4">
                        <div class="flex items-center justify-between gap-4 py-3 first:pt-0">
                            <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide shrink-0">Name</span>
                            <span class="text-[13px] text-slate-800 dark:text-slate-100 font-medium text-right">{{ $office->name }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-3">
                            <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide shrink-0">Code</span>
                            <code class="text-[13px] font-mono font-semibold text-accent-600 dark:text-accent-300 bg-accent-50 dark:bg-accent-900/30 px-2.5 py-1 rounded-lg border border-accent-100 dark:border-accent-800/40">{{ $office->code }}</code>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-3">
                            <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide shrink-0">Country</span>
                            <span class="badge-custom badge-teal">{{ $office->country_code }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-3 last:pb-0">
                            <span class="text-[12px] font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wide shrink-0">Currency</span>
                            <div class="text-right">
                                <span class="badge-custom {{ $cur['badge'] }}">{{ $office->currency }}</span>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1">{{ $currencyLabel }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                @if ($office->isSystem())
                    <div class="flex items-start gap-3 p-4 rounded-xl border border-purple-200 dark:border-purple-800/40 bg-purple-50 dark:bg-purple-900/15">
                        <div class="w-9 h-9 rounded-lg bg-purple-100 dark:bg-purple-900/40 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
                            </svg>
                        </div>
                        <div>
                            <p class="text-[13px] font-semibold text-purple-800 dark:text-purple-200">System configuration office</p>
                            <p class="text-[12px] text-purple-600/90 dark:text-purple-300/80 mt-0.5 leading-relaxed">
                                This office is part of the initial accounting setup. Changes and deletion require the
                                <code class="text-[11px] bg-purple-100 dark:bg-purple-900/50 px-1 rounded">manage_system</code> permission.
                            </p>
                        </div>
                    </div>
                @endif

                @if ($office->children->isNotEmpty())
                    <div class="section-card">
                        <div class="section-title">
                            <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z"/>
                            </svg>
                            Child offices
                            <span class="ml-auto text-[11px] text-slate-400 dark:text-slate-500 font-normal">{{ $office->children->count() }} total</span>
                        </div>

                        <div class="flex flex-col gap-2 mt-2">
                            @foreach ($office->children as $child)
                                @php
                                    $childCur = $currencyColors[$child->currency] ?? ['badge' => 'badge-blue'];
                                @endphp
                                <a href="{{ route('admin.accounting.offices.show', $child) }}"
                                   class="flex items-center justify-between gap-3 p-3 rounded-lg border border-slate-200 dark:border-slate-700 hover:border-accent-300 dark:hover:border-accent-600 hover:bg-accent-50/80 dark:hover:bg-accent-900/10 transition-colors group">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-8 h-8 rounded-lg {{ ($childCur['bg'] ?? 'bg-slate-100') }} flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4 {{ $childCur['text'] ?? 'text-slate-500' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" d="M2.25 21h19.5M4.5 19.5V10.5m15 6V10.5M4.5 10.5h15M4.5 10.5V6.75A2.25 2.25 0 016.75 4.5h10.5A2.25 2.25 0 0119.5 6.75v3.75"/>
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="text-[13px] font-medium text-slate-700 dark:text-slate-200 group-hover:text-accent-600 dark:group-hover:text-accent-400 transition-colors truncate">
                                                {{ $child->name }}
                                            </p>
                                            <p class="text-[11px] text-slate-400 font-mono">{{ $child->code }} · {{ $child->country_code }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="badge-custom {{ $childCur['badge'] }} text-[10px]">{{ $child->currency }}</span>
                                        @if ($child->isSystem())
                                            <span class="badge-custom badge-purple text-[10px]">System</span>
                                        @endif
                                        <svg class="w-3.5 h-3.5 text-slate-300 group-hover:text-accent-400 transition-colors" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
                                        </svg>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Right --}}
            <div class="space-y-5">

                <div class="section-card">
                    <div class="section-title">
                        <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12"/>
                        </svg>
                        Hierarchy
                    </div>

                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] uppercase tracking-wider text-slate-400 font-medium">Level</span>
                            @if ($isRoot)
                                <span class="badge-custom badge-blue">Root office</span>
                            @else
                                <span class="badge-custom badge-teal">Sub-office</span>
                            @endif
                        </div>

                        @if ($office->parent)
                            <div>
                                <p class="text-[11px] uppercase tracking-wider text-slate-400 font-medium mb-2">Parent</p>
                                <a href="{{ route('admin.accounting.offices.show', $office->parent) }}"
                                   class="flex items-center gap-2.5 p-3 rounded-lg border border-slate-200 dark:border-slate-700 hover:border-accent-300 hover:bg-accent-50 dark:hover:bg-accent-900/10 transition-colors group">
                                    <div class="w-8 h-8 rounded-lg bg-accent-50 dark:bg-accent-900/30 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4 text-accent-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" d="M15 11.25l-3-3m0 0l-3 3m3-3v7.5"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-[13px] font-medium text-slate-700 dark:text-slate-200 group-hover:text-accent-600 truncate">{{ $office->parent->name }}</p>
                                        <p class="text-[11px] font-mono text-slate-400">{{ $office->parent->code }}</p>
                                    </div>
                                </a>
                            </div>
                        @else
                            <div class="p-3 rounded-lg border border-dashed border-slate-200 dark:border-slate-600 bg-slate-50/80 dark:bg-slate-800/50 text-[12px] text-slate-500 dark:text-slate-400">
                                Top of the organization tree — no parent office.
                            </div>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5 text-center">
                        <p class="text-[10px] uppercase tracking-wider text-slate-400 font-medium mb-1">Children</p>
                        <p class="text-2xl font-bold text-accent-600 dark:text-accent-400">{{ $office->children->count() }}</p>
                    </div>
                    <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5 text-center">
                        <p class="text-[10px] uppercase tracking-wider text-slate-400 font-medium mb-1">Siblings</p>
                        <p class="text-2xl font-bold text-slate-800 dark:text-slate-100">{{ $siblingsCount }}</p>
                    </div>
                </div>

                <div class="section-card">
                    <div class="section-title">
                        <svg class="w-4 h-4 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Record timeline
                    </div>

                    <div class="space-y-4">
                        <div>
                            <p class="text-[11px] uppercase tracking-wider text-slate-400 font-medium mb-1">Created</p>
                            <p class="text-[13px] text-slate-700 dark:text-slate-200 font-medium">{{ $office->created_at?->format('M d, Y') ?? '—' }}</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">{{ $office->created_at?->format('h:i A') }} · {{ $office->created_at?->diffForHumans() }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] uppercase tracking-wider text-slate-400 font-medium mb-1">Last updated</p>
                            <p class="text-[13px] text-slate-700 dark:text-slate-200 font-medium">{{ $office->updated_at?->format('M d, Y') ?? '—' }}</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">{{ $office->updated_at?->format('h:i A') }} · {{ $office->updated_at?->diffForHumans() }}</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl p-4 {{ $cur['bg'] }} border border-slate-200/60 dark:border-slate-700">
                    <p class="text-[11px] uppercase tracking-wider {{ $cur['text'] }} font-semibold mb-1">Default currency</p>
                    <p class="text-lg font-bold text-slate-800 dark:text-slate-100">{{ $office->currency }}</p>
                    <p class="text-[12px] text-slate-600 dark:text-slate-400 mt-1">Used as the default for future expense entries in this office.</p>
                </div>
            </div>
        </div>

        {{-- Footer --}}
        <div class="sticky-footer mt-5 -mx-5 rounded-none">
            <div class="max-w-5xl mx-auto flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <svg class="w-3.5 h-3.5 text-accent-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>ID: <code class="font-mono text-slate-500">{{ $office->id }}</code></span>
                </div>
                <div class="flex gap-2.5">
                    <a href="{{ route('admin.accounting.offices.index') }}"
                       class="px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors font-medium">
                        Back to list
                    </a>
                    @can('accounting.offices.edit')
                        <a href="{{ route('admin.accounting.offices.edit', $office) }}"
                           class="px-5 py-2.5 text-sm rounded-xl bg-accent-400 hover:bg-accent-600 text-white font-semibold transition-colors inline-flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            Edit office
                        </a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
@endsection