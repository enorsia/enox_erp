@php
    $existingAttachments = ($expense ?? null)?->attachments->map(fn ($a) => [
        'id' => $a->id,
        'name' => $a->original_name,
        'size' => $a->size,
    ])->values() ?? collect();
@endphp

<div class="section-card lg:sticky lg:top-24">
    <div class="section-title">Attachments</div>
    <p class="section-desc">Add or remove files here, then save the expense.</p>

    <div class="mt-4">
        <input type="file" id="attachment_picker" x-ref="attachmentPicker" multiple class="sr-only"
               accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx,.xls,.xlsx,.csv,.txt"
               @change="addNewFiles($event)"/>
        <button type="button" @click="$refs.attachmentPicker.click()"
                class="w-full py-2.5 text-[13px] rounded-lg border border-dashed border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:border-accent-400 hover:text-accent-600 font-medium transition-colors">
            + Add files
        </button>
        <input type="file" x-ref="attachmentsInput" name="attachments[]" multiple class="hidden"/>
        <p class="f-hint mt-2">Max 10 MB per file. Nothing is stored until you save.</p>
        @error('attachments')
            <p class="f-error">{{ $message }}</p>
        @enderror
        @error('attachments.*')
            <p class="f-error">{{ $message }}</p>
        @enderror
    </div>

    <ul class="mt-4 space-y-2 max-h-[min(420px,50vh)] overflow-y-auto" x-show="existing.length > 0 || newFiles.length > 0">
        <template x-for="row in existing" :key="'ex-' + row.id">
            <li class="flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50/80 dark:bg-slate-800/50 text-[12px]"
                :class="removedIds.includes(row.id) ? 'opacity-50' : ''">
                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M19.5 14.25v2.25A2.25 2.25 0 0117.25 20.25H6.75a2.25 2.25 0 01-2.25-2.25v-2.25M12 3v12m0 0l-3.75-3.75M12 15l3.75-3.75"/></svg>
                <div class="min-w-0 flex-1">
                    <p class="font-medium text-slate-700 dark:text-slate-200 truncate" :class="removedIds.includes(row.id) && 'line-through'" x-text="row.name"></p>
                    <p class="text-slate-400 text-[10px]" x-show="row.size" x-text="formatSize(row.size)"></p>
                </div>
                <button type="button"
                        class="shrink-0 text-[11px] font-semibold px-2 py-1 rounded-md"
                        :class="removedIds.includes(row.id) ? 'text-emerald-600 hover:bg-emerald-50' : 'text-red-500 hover:bg-red-50'"
                        @click="toggleRemoveExisting(row.id)"
                        x-text="removedIds.includes(row.id) ? 'Undo' : 'Remove'"></button>
            </li>
        </template>

        <template x-for="(file, index) in newFiles" :key="'new-' + index + '-' + file.name">
            <li class="flex items-center gap-2 px-3 py-2 rounded-lg border border-accent-200 dark:border-accent-800/40 bg-accent-50/40 dark:bg-accent-900/20 text-[12px]">
                <svg class="w-4 h-4 text-accent-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                <div class="min-w-0 flex-1">
                    <p class="font-medium text-slate-700 dark:text-slate-200 truncate" x-text="file.name"></p>
                    <p class="text-slate-400 text-[10px]" x-text="formatSize(file.size)"></p>
                </div>
                <span class="badge-custom badge-blue text-[9px] shrink-0">New</span>
                <button type="button" class="shrink-0 text-red-500 text-[11px] font-semibold px-2 py-1 rounded-md hover:bg-red-50"
                        @click="removeNewFile(index)">Remove</button>
            </li>
        </template>
    </ul>

    <p class="text-[12px] text-slate-400 mt-3 text-center" x-show="existing.length === 0 && newFiles.length === 0">
        No attachments yet.
    </p>

    <template x-for="id in removedIds" :key="'hid-' + id">
        <input type="hidden" name="remove_attachment_ids[]" :value="id"/>
    </template>
</div>