@php
    $existingAttachments = isset($voucher)
        ? $voucher->attachments
            ->map(fn ($a) => [
                'id' => $a->id,
                'file_name' => $a->file_name,
                'file_size' => $a->file_size,
                'mime_type' => $a->mime_type,
            ])
            ->values()
        : collect();
@endphp

<div class="section-card" data-voucher-attachments data-existing='@json($existingAttachments)'>
    <div class="section-title">Attachments</div>
    <p class="section-desc mb-4">Optional supporting documents (PDF, JPG, PNG). Click the box to add files; you can add more than once before saving.</p>

    <div class="flex flex-col sm:flex-row gap-4 sm:items-start">
        <button type="button" data-voucher-attachment-dropzone
            class="shrink-0 w-32 h-32 rounded-xl border-2 border-dashed border-emerald-500 bg-emerald-50/80 dark:bg-emerald-950/30
                text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100/90 dark:hover:bg-emerald-900/40
                hover:border-emerald-600 transition-colors flex flex-col items-center justify-center gap-1.5 p-3 text-center cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">
            <svg class="w-8 h-8 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span class="text-[11px] font-semibold leading-tight">Add file</span>
        </button>

        <div class="flex-1 min-w-0">
            <ul data-voucher-attachment-list class="space-y-2 text-[13px]"></ul>
            <p data-voucher-attachment-empty class="text-[12px] text-slate-400 dark:text-slate-500 py-2">No files yet.</p>
        </div>
    </div>

    <input type="file" data-voucher-attachment-input name="attachments[]" accept=".pdf,.jpg,.jpeg,.png" multiple
        class="sr-only" tabindex="-1" />
    <div data-voucher-attachment-remove-fields class="hidden" aria-hidden="true"></div>
</div>