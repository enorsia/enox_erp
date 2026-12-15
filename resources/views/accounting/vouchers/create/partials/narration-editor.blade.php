@php
    $narrationId = $narrationId ?? 'voucher_narration';
    $editorId = $editorId ?? 'voucher_narration_editor';
    $narrationValue = old('narration', isset($voucher) ? $voucher->narration : '');
@endphp

<div>
    <label class="f-label" for="{{ $narrationId }}">Narration</label>
    <input type="hidden" name="narration" id="{{ $narrationId }}" value="{{ $narrationValue }}" />
    <div class="voucher-quill rounded-lg overflow-hidden border border-transparent focus-within:border-accent-400/60">
        <div id="{{ $editorId }}" data-voucher-quill-editor data-hidden-input="{{ $narrationId }}"
            data-placeholder="Overall explanation for this voucher (shown on reports and review)."></div>
    </div>
    <p class="f-hint mt-1">Use basic formatting if needed — stored as HTML on the voucher header.</p>
</div>