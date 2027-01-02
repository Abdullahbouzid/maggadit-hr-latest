@php($formId = $formId ?? 'bulk-form')
<form method="POST" action="{{ $action }}" id="{{ $formId }}" class="js-bulk-form" data-confirm="{{ $confirm ?? __('هل أنت متأكد من حذف العناصر المحددة؟') }}" data-confirm-title="{{ __('تأكيد الحذف الجماعي') }}" hidden>
  @csrf
  @method('DELETE')
</form>
<div class="bulk-bar js-bulk-bar" data-bulk-form="{{ $formId }}" hidden>
  <div class="bulk-count">
    <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-check-circle"></use></svg>
    <span data-bulk-count>0</span> {{ $selectedLabel ?? __('عنصر محدد') }}
  </div>
  <div class="row" style="gap:8px">
    <button type="button" class="btn btn-ghost btn-sm js-bulk-clear">{{ __('إلغاء التحديد') }}</button>
    <button type="submit" form="{{ $formId }}" class="btn btn-danger btn-sm">{{ $buttonLabel ?? __('حذف المحدد') }}</button>
  </div>
</div>
