@extends('admin.layout')

@section('title', __('أنواع الإجازات'))
@section('crumb', __('أنواع الإجازات'))
@section('page', 'leave-types')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('أنواع الإجازات') }}</h1>
      <p class="page-desc">{{ $types->count() }} {{ __('أنواع · إعدادات مستقلة لكل نوع (الرصيد، الترحيل، العطلات، الموافقات)') }}</p>
      <div class="page-actions">
      <a class="btn btn-primary" href="{{ route('admin.leave-types.create') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-plus"></use></svg> {{ __('نوع جديد') }}
      </a>
    </div>
  </div>
  </div>

  <div class="card mb-16">
    @can('leave-types.delete')
      @include('admin.partials.bulk-delete', [
        'formId' => 'bulk-leave-types',
        'action' => route('admin.leave-types.bulk-destroy'),
        'selectedLabel' => __('نوع إجازة محدد'),
        'confirm' => __('حذف أنواع الإجازات المحددة؟ سيتم تخطي الأنواع المرتبطة بأرصدة أو طلبات.'),
      ])
    @endcan
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            @can('leave-types.delete')@include('admin.partials.bulk-select-all', ['formId' => 'bulk-leave-types'])@endcan
            <th>{{ __('النوع') }}</th>
            <th>{{ __('الرمز') }}</th>
            <th>{{ __('الرصيد السنوي') }}</th>
            <th>{{ __('طريقة الاستحقاق') }}</th>
            <th>{{ __('ترحيل') }}</th>
            <th>{{ __('حد الترحيل') }}</th>
            <th>{{ __('موافقة') }}</th>
            <th>{{ __('يخصم رصيد') }}</th>
            <th>{{ __('العطلات') }}</th>
            <th>{{ __('أيام الراحة') }}</th>
            <th>{{ __('مدفوع') }}</th>
            <th>{{ __('إجراءات') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($types as $type)
            <tr>
              @can('leave-types.delete')@include('admin.partials.bulk-checkbox', ['formId' => 'bulk-leave-types', 'id' => $type->id, 'label' => $type->name_ar])@endcan
              <td><b><a href="{{ route('admin.leave-types.show', $type) }}">{{ $type->name_ar }}</a></b><div class="sub">{{ $type->name_en }}</div></td>
              <td class="mono small">{{ $type->code }}</td>
              <td class="num">{{ rtrim(rtrim(number_format((float) $type->annual_days, 2), '0'), '.') }} {{ __('يوم') }}</td>
              <td class="small">{{ $type->accrual_mode?->getLabel() ?? __('سنوي') }}</td>
              <td class="small">{{ $type->carry_over ? __('نعم') : __('لا') }}</td>
              <td class="num">{{ rtrim(rtrim(number_format((float) $type->max_carry_over_days, 2), '0'), '.') }}</td>
              <td class="small">{{ $type->requires_approval ? __('نعم') : __('لا') }}</td>
              <td class="small">{{ $type->deducts_balance ? __('نعم') : __('لا') }}</td>
              <td class="small">{{ $type->counts_holidays ? __('نعم') : __('لا') }}</td>
              <td class="small">{{ $type->counts_weekends ? __('نعم') : __('لا') }}</td>
              <td class="small">{{ $type->is_paid ? __('نعم') : __('لا') }}</td>
              <td><div class="table-actions">
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.leave-types.show', $type) }}">{{ __('عرض') }}</a>
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.leave-types.edit', $type) }}">{{ __('تعديل') }}</a>
                @can('leave-types.delete')
                  @include('admin.partials.delete-form', [
                    'action' => route('admin.leave-types.destroy', $type),
                    'confirm' => __('حذف نوع الإجازة').' '.$type->name_ar.'؟',
                  ])
                @endcan
              </div></td>
            </tr>
          @empty
            <tr><td colspan="12" class="muted" style="text-align:center;padding:30px">{{ __('لا توجد أنواع إجازات.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

@endsection
