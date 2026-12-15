<div class="section-card">
    <div class="section-title">Attachments</div>
    <p class="section-desc">Optional supporting documents (PDF, JPG, PNG). Saving this step stores files on the draft when upload is enabled.</p>
    <input type="file" name="attachments[]" accept=".pdf,.jpg,.jpeg,.png" multiple
        class="block w-full text-[13px] text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-accent-50 file:text-accent-700 file:font-semibold" />
    @if (isset($voucher) && $voucher->attachments->isNotEmpty())
        <ul class="mt-3 text-[12px] text-slate-500 space-y-1">
            @foreach ($voucher->attachments as $file)
                <li>{{ $file->file_name }}</li>
            @endforeach
        </ul>
    @endif
</div>