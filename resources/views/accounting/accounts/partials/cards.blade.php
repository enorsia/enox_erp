@forelse ($accounts as $account)
    <div
        class="order-card bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 flex flex-col sm:flex-row sm:items-start gap-3">
        <div class="flex-1 min-w-0 space-y-2">
            @include('accounting.accounts.partials.tree-path', ['account' => $account])
            <div class="flex flex-wrap items-center gap-2 text-[12px] text-slate-500 dark:text-slate-400">
                <code
                    class="text-[11px] font-mono text-accent-600 dark:text-accent-300 bg-accent-50 dark:bg-accent-900/30 px-2 py-0.5 rounded">{{ $account->account_code }}</code>
                @if ($account->is_group)
                    <span class="badge-custom badge-blue text-[10px]">Group</span>
                @else
                    <span class="badge-custom badge-amber text-[10px]">Posting</span>
                @endif
                @if ($account->is_active)
                    <span class="badge-custom badge-green text-[10px]">Active</span>
                @else
                    <span class="badge-custom badge-red text-[10px]">Inactive</span>
                @endif
            </div>
        </div>
        <div class="flex justify-end shrink-0">
            @include('accounting.accounts.partials.actions', ['account' => $account])
        </div>
    </div>
@empty
    <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-8 text-center">
        <p class="text-sm text-slate-400 dark:text-slate-500">No accounts found.</p>
    </div>
@endforelse