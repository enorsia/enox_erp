@props(['voucher'])

@php
    $statusBadge = match ($voucher->status) {
        'draft' => 'badge-amber',
        'posted' => 'badge-green',
        'rejected', 'cancelled' => 'badge-red',
        default => 'badge-blue',
    };
    $statusChoices = $voucher->statusChoices();
@endphp

<section class="section-card flex flex-col gap-4" aria-labelledby="voucher-status-heading">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <h2 id="voucher-status-heading" class="text-sm font-semibold text-slate-800 dark:text-slate-100">Workflow</h2>
            <p class="text-[12px] text-slate-500 dark:text-slate-400 mt-0.5">Current step and available actions</p>
        </div>
        <span class="badge-custom {{ $statusBadge }} text-[10px] capitalize shrink-0">{{ $voucher->status }}</span>
    </div>

    @if ($voucher->statusHint() !== '')
        <p class="text-[13px] leading-relaxed text-slate-600 dark:text-slate-300 rounded-lg bg-slate-50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-700 px-3 py-2.5">
            {{ $voucher->statusHint() }}
        </p>
    @endif

    @if ($voucher->statusLogs->isNotEmpty())
        <div>
            <h3 class="text-[11px] uppercase tracking-wide text-slate-400 font-semibold mb-2">Status history</h3>
            <ul class="space-y-2 max-h-48 overflow-y-auto pr-1">
                @foreach ($voucher->statusLogs as $log)
                    <li class="rounded-lg border border-slate-200 dark:border-slate-600 px-3 py-2">
                        <p class="text-[12px] text-slate-500 dark:text-slate-400">
                            <span class="capitalize">{{ $log->from_status }}</span>
                            <span aria-hidden="true"> → </span>
                            <span class="capitalize font-medium text-slate-700 dark:text-slate-200">{{ $log->to_status }}</span>
                        </p>
                        <p class="text-[11px] text-slate-400 mt-0.5">
                            {{ $log->changedBy->name ?? '—' }}
                            · {{ $log->created_at ?? '—' }}
                        </p>
                        @if ($log->reason)
                            <p class="text-[13px] text-slate-700 dark:text-slate-200 mt-1.5">{{ $log->reason }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($statusChoices !== [])
        <form method="POST" action="{{ route('admin.accounting.vouchers.status', $voucher) }}"
            class="pt-3 border-t border-slate-100 dark:border-slate-700 space-y-3"
            x-data="{
                statusReason: '',
                reasonError: '',
                needsReason: {{ \Illuminate\Support\Js::from(collect($statusChoices)->contains(fn ($action) => ! empty($action['needs_reason']))) }},
                submitStatus(event, needsReason) {
                    if (needsReason && this.statusReason.trim() === '') {
                        event.preventDefault();
                        this.reasonError = 'A reason is required.';
                    }
                }
            }">
            @csrf
            @if (collect($statusChoices)->contains(fn ($action) => ! empty($action['needs_reason'])))
                <div>
                    <label for="voucher-status-reason" class="block text-[12px] font-semibold text-slate-600 dark:text-slate-300 mb-1">
                        Reason
                        <span class="font-normal text-slate-400">(required for reject or cancel)</span>
                    </label>
                    <textarea id="voucher-status-reason" name="reason" x-model="statusReason" rows="3" maxlength="2000"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 py-2 text-[13px] text-slate-800 dark:text-slate-100"
                        placeholder="Explain why this voucher is rejected or cancelled"></textarea>
                    <p class="mt-1 text-[12px] text-red-600" x-show="reasonError" x-text="reasonError" x-cloak></p>
                </div>
            @endif
            <div class="flex flex-col sm:flex-row sm:flex-wrap gap-2">
                @foreach ($statusChoices as $action)
                    <button type="submit" name="status" value="{{ $action['status'] }}"
                        @click="submitStatus($event, {{ ! empty($action['needs_reason']) ? 'true' : 'false' }})"
                        title="{{ $action['direction'] }}"
                        class="inline-flex items-center justify-center px-4 h-10 text-[13px] rounded-xl font-semibold transition-colors w-full sm:w-auto
                            @if ($action['tone'] === 'danger')
                                border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 bg-white dark:bg-slate-800 hover:bg-red-50 dark:hover:bg-red-900/20
                            @elseif ($action['tone'] === 'primary')
                                bg-accent-400 hover:bg-accent-600 text-white
                            @else
                                border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700
                            @endif">
                        {{ $action['label'] }}
                    </button>
                @endforeach
            </div>
        </form>
    @elseif (in_array($voucher->status, ['posted', 'cancelled'], true))
        <p class="text-[13px] text-slate-500 dark:text-slate-400 pt-2 border-t border-slate-100 dark:border-slate-700">
            @if ($voucher->status === 'posted')
                This voucher is posted and locked. Use a reversal voucher to adjust entries.
            @else
                This voucher is cancelled and cannot be changed.
            @endif
        </p>
    @endif
</section>