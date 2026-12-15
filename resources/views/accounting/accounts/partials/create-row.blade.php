<tr class="coa-create-row border-b border-slate-100 dark:border-slate-700/80 hover:bg-slate-50/40 dark:hover:bg-slate-800/30 align-middle"
    data-coa-row>
    <td class="px-2 py-2 w-8 text-center text-[11px] text-slate-400">
        <span class="coa-row-number">{{ (int) $index + 1 }}</span>
    </td>
    <td class="px-2 py-2 min-w-[6.5rem]">
        <select name="accounts[{{ $index }}][account_type]" required
            data-msg-required="Required."
            class="coa-inline-select coa-account-type w-full tom-select f-input">
            <option value="">— Select type —</option>
            @foreach ($account_base_types as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>
    </td>
    <td class="px-2 py-2 min-w-[16rem]">
        <select name="accounts[{{ $index }}][parent_id]"
            class="coa-inline-select coa-parent-field w-full tom-select f-input">
            <option value="">— Select parent —</option>
        </select>
    </td>
    <td class="px-2 py-2 min-w-[9rem]">
        <input type="text" name="accounts[{{ $index }}][account_name]" maxlength="150" required
            data-msg-required="Required."
            data-msg-maxlength="Max 150 chars."
            placeholder="Name"
            class="coa-inline-input f-input w-full"
            value="" />
    </td>
    <td class="px-2 py-2 min-w-[8rem]">
        <input type="text" name="accounts[{{ $index }}][description]" maxlength="500" placeholder="Optional"
            class="coa-inline-input f-input w-full" value="" />
    </td>
    <td class="px-2 py-2 text-center w-14">
        <div class="flex justify-center">
            <input type="hidden" name="accounts[{{ $index }}][is_postable]" value="0" />
            <input type="checkbox" name="accounts[{{ $index }}][is_postable]" value="1"
                class="coa-is-postable w-4 h-4 rounded border-slate-300 text-accent-400 focus:ring-accent-400"
                title="Postable" />
        </div>
    </td>
    <td class="px-2 py-2 min-w-[6.5rem] coa-conditional-cell coa-cash-bank-field">
        <select name="accounts[{{ $index }}][cash_bank_type]"
            class="coa-inline-select coa-cash-field w-full"
            @disabled(true)>
            <option value="">—</option>
            <option value="cash">Cash</option>
            <option value="bank">Bank</option>
        </select>
    </td>
    <td class="px-2 py-2 min-w-[6.5rem] coa-conditional-cell coa-office-field-cell">
        <select name="accounts[{{ $index }}][office_id]"
            class="coa-inline-select coa-office-field w-full"
            @disabled(true)>
            <option value="">Both</option>
            @foreach ($offices as $office)
                <option value="{{ $office->id }}">
                    {{ $office->country_code }}
                </option>
            @endforeach
        </select>
    </td>
    <td class="px-2 py-2 text-center w-14">
        <div class="flex justify-center">
            <input type="hidden" name="accounts[{{ $index }}][is_active]" value="0" />
            <input type="checkbox" name="accounts[{{ $index }}][is_active]" value="1"
                class="w-4 h-4 rounded border-slate-300 text-accent-400 focus:ring-accent-400"
                @checked(true)
                title="Active" />
        </div>
    </td>
    <td class="px-1 py-2 w-9 text-center">
        <button type="button"
            class="coa-remove-row hidden w-7 h-7 rounded-md text-slate-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20"
            data-coa-remove title="Remove">
            <svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </td>
</tr>
