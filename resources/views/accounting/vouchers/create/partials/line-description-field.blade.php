@php
    $inputName = $inputName ?? 'line_description';
    $inputId = $inputId ?? 'line_description_' . uniqid();
    $editorId = $editorId ?? $inputId . '_editor';
    $value = $value ?? old($inputName);
    $label = $label ?? 'Line description';
@endphp

<div class="min-w-0">
    @if ($showLabel ?? true)
        <label class="f-label text-[12px] mb-1.5" for="{{ $inputId }}">{{ $label }}</label>
    @endif
    <input type="hidden" name="{{ $inputName }}" id="{{ $inputId }}" value="{{ $value }}" />
    <div class="voucher-quill voucher-quill--line rounded-lg overflow-hidden border border-slate-200 dark:border-slate-600 focus-within:border-accent-400/70">
        <div id="{{ $editorId }}" data-voucher-quill-editor data-hidden-input="{{ $inputId }}"
            data-placeholder="{{ $placeholder ?? 'Notes for this line — optional, supports basic formatting.' }}"></div>
    </div>
</div>