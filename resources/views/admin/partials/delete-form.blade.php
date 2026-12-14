<form class="inline-form" method="POST" action="{{ $action }}" data-confirm="{{ $confirm }}">
  @csrf
  @method('DELETE')
  <button class="{{ $buttonClass ?? 'btn btn-ghost btn-sm is-danger' }}" type="submit">{{ $label ?? __('حذف') }}</button>
</form>
