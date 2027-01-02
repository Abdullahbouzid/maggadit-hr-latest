@extends('admin.layout')

@section('title', __('الموظفون'))
@section('crumb', __('الموظفون'))
@section('page', 'employees')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">{{ __('الموظفون') }}</h1>
      <p class="page-desc">{{ $employees->total() }} {{ __('موظف · بيانات الموظفين ومواقع العمل والمديرين المباشرين') }}</p>
    </div>
    <div class="page-actions">
      @can('employees.create')
        <a class="btn btn-outline" href="{{ route('admin.employees.import') }}">
          <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-upload"></use></svg> {{ __('استرداد') }}
        </a>
      @endcan
      <a class="btn btn-outline" href="{{ route('admin.reports.export') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-download"></use></svg> {{ __('تصدير القائمة') }}
      </a>
      <a class="btn btn-primary" href="{{ route('admin.employees.create') }}">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-plus"></use></svg> {{ __('إضافة موظف') }}
      </a>
    </div>
  </div>

  <div class="grid g4 mb-16">
    <div class="stat" style="padding:15px">
      <div class="stat-top">
        <div class="stat-icon"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-users"></use></svg></div>
        <div><div class="stat-label">{{ __('إجمالي الموظفين') }}</div><div class="stat-value" style="font-size:22px">{{ $counts['total'] }}</div></div>
      </div>
    </div>
    <div class="stat" style="padding:15px">
      <div class="stat-top">
        <div class="stat-icon green"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-user-check"></use></svg></div>
        <div><div class="stat-label">{{ __('نشط') }}</div><div class="stat-value" style="font-size:22px">{{ $counts['active'] }}</div></div>
      </div>
    </div>
    <div class="stat" style="padding:15px">
      <div class="stat-top">
        <div class="stat-icon amber"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-alert"></use></svg></div>
        <div><div class="stat-label">{{ __('موقوف') }}</div><div class="stat-value" style="font-size:22px">{{ $counts['suspended'] }}</div></div>
      </div>
    </div>
    <div class="stat" style="padding:15px">
      <div class="stat-top">
        <div class="stat-icon red"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-x-circle"></use></svg></div>
        <div><div class="stat-label">{{ __('منتهي الخدمة') }}</div><div class="stat-value" style="font-size:22px">{{ $counts['terminated'] }}</div></div>
      </div>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-body" style="padding:16px 20px">
      <form method="GET" class="row wrap" style="gap:10px;align-items:flex-end">
        <div class="field" style="flex:1;min-width:200px">
          <label>{{ __('بحث') }}</label>
          <div class="input-group">
            <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-search"></use></svg>
            <input class="input" name="q" placeholder="{{ __('الاسم، الرقم الوظيفي أو الهاتف…') }}" value="{{ request('q') }}">
          </div>
        </div>
        <div class="field" style="width:180px">
          <label>{{ __('القسم') }}</label>
          <select class="select" name="department">
            <option value="">{{ __('كل الأقسام') }}</option>
            @foreach ($departments as $department)
              <option value="{{ $department->id }}" @selected(request('department') == $department->id)>{{ $department->name_ar }}</option>
            @endforeach
          </select>
        </div>
        <div class="field" style="width:180px">
          <label>{{ __('الموقع') }}</label>
          <select class="select" name="location">
            <option value="">{{ __('كل المواقع') }}</option>
            @foreach ($locations as $location)
              <option value="{{ $location->id }}" @selected(request('location') == $location->id)>{{ $location->name_ar }}</option>
            @endforeach
          </select>
        </div>
        <div class="field" style="width:150px">
          <label>{{ __('الحالة') }}</label>
          <select class="select" name="status">
            <option value="">{{ __('الكل') }}</option>
            @foreach ($statuses as $status)
              <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->getLabel() }}</option>
            @endforeach
          </select>
        </div>
        <button class="btn btn-primary" type="submit">{{ __('تصفية') }}</button>
        <a class="btn btn-ghost" href="{{ route('admin.employees.index') }}">{{ __('مسح') }}</a>
      </form>
    </div>
  </div>

  <form method="POST" action="{{ route('admin.employees.bulk') }}" id="bulk-form" data-confirm="{{ __('تطبيق التعديل الجماعي على الموظفين المحددين؟') }}">
    @csrf
  </form>
  @can('employees.delete')
    <form method="POST" action="{{ route('admin.employees.bulk-destroy') }}" id="employee-bulk-delete-form" data-confirm="{{ __('حذف الموظفين المحددين؟ لا يمكن التراجع.') }}" data-confirm-title="{{ __('تأكيد الحذف الجماعي') }}" hidden>
      @csrf
      @method('DELETE')
    </form>
  @endcan

  <div class="card">
    @canany(['employees.update', 'employees.delete'])
      <div class="bulk-bar" id="bulk-bar" hidden>
        <div class="bulk-count">
          <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-user-check"></use></svg>
          <span id="bulk-count">0</span> {{ __('موظف محدد') }}
        </div>
        <div class="row" style="gap:8px">
          <button type="button" class="btn btn-ghost btn-sm" id="bulk-clear">{{ __('إلغاء التحديد') }}</button>
          @can('employees.update')
            <button type="button" class="btn btn-primary btn-sm" id="bulk-open">
              <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-edit"></use></svg>
              {{ __('تعديل جماعي') }}
            </button>
          @endcan
          @can('employees.delete')
            <button type="button" class="btn btn-danger btn-sm" id="bulk-delete">{{ __('حذف المحدد') }}</button>
          @endcan
        </div>
      </div>
    @endcan
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            @canany(['employees.update', 'employees.delete'])
              <th style="width:38px"><input type="checkbox" id="bulk-all" form="bulk-form" aria-label="{{ __('تحديد الكل') }}"></th>
            @endcan
            <th>{{ __('الموظف') }}</th><th>{{ __('القسم') }}</th><th>{{ __('المسمى الوظيفي') }}</th><th>{{ __('الموقع') }}</th><th>{{ __('الدوام') }}</th><th>{{ __('الهاتف') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('إجراءات') }}</th></tr>
        </thead>
        <tbody>
          @forelse ($employees as $employee)
            <tr>
              @canany(['employees.update', 'employees.delete'])
                <td><input type="checkbox" class="bulk-check" name="employee_ids[]" value="{{ $employee->id }}" form="bulk-form" aria-label="{{ $employee->full_name_ar }}"></td>
              @endcan
              <td>
                <div class="person">
                  <span class="avatar">{{ mb_substr($employee->full_name_ar, 0, 1) }}</span>
                  <div>
                    <div class="p-name"><a href="{{ route('admin.employees.show', $employee) }}">{{ $employee->full_name_ar }}</a></div>
                    <div class="p-meta mono">{{ $employee->employee_number }}</div>
                  </div>
                </div>
              </td>
              <td class="small">{{ $employee->department?->name_ar ?? '—' }}</td>
              <td class="small">{{ $employee->jobPosition?->title_ar ?? '—' }}</td>
              <td class="small">{{ $employee->workLocation?->name_ar ?? '—' }}</td>
              <td class="num small">{{ $employee->start_time }} — {{ $employee->end_time }}</td>
              <td class="num small">{{ $employee->phone ?? '—' }}</td>
              <td>
                <span class="badge {{ ['active' => 'b-success', 'suspended' => 'b-warning', 'resigned' => 'b-neutral', 'terminated' => 'b-danger'][$employee->status->value] ?? 'b-neutral' }}">
                  {{ $employee->status->getLabel() }}
                </span>
              </td>
              <td>
                <div class="table-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.employees.show', $employee) }}">{{ __('عرض') }}</a>
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.employees.edit', $employee) }}">{{ __('تعديل') }}</a>
                  @can('employees.delete')
                    @include('admin.partials.delete-form', [
                      'action' => route('admin.employees.destroy', $employee),
                      'confirm' => __('حذف الموظف').' '.$employee->full_name_ar.'؟',
                    ])
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="9" class="muted" style="text-align:center;padding:30px">{{ __('لا يوجد موظفون مطابقون.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $employees])
  </div>

@can('employees.update')
  <div class="modal-backdrop" id="bulk-modal" style="display:none" aria-hidden="true">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="bulk-title">
      <div class="modal-head">
        <div class="card-title" id="bulk-title">{{ __('تعديل جماعي') }}</div>
        <div class="muted small" style="margin-inline-start:auto"><span id="bulk-modal-count">0</span> {{ __('موظف محدد') }}</div>
      </div>
      <div class="modal-body">
        <p class="small muted" style="margin-top:0">{{ __('اترك أي حقل على «بدون تغيير» ليحتفظ الموظفون بقيمته الحالية.') }}</p>

        <div class="form-grid two">
          <div class="field">
            <label>{{ __('القسم') }}</label>
            <select class="select" name="department_id" form="bulk-form">
              <option value="">{{ __('بدون تغيير') }}</option>
              @foreach ($departments as $department)
                <option value="{{ $department->id }}">{{ $department->name_ar }}</option>
              @endforeach
            </select>
          </div>
          <div class="field">
            <label>{{ __('المسمى الوظيفي') }}</label>
            <select class="select" name="job_position_id" form="bulk-form">
              <option value="">{{ __('بدون تغيير') }}</option>
              @foreach ($positions as $position)
                <option value="{{ $position->id }}">{{ $position->title_ar }}</option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="field mt-16">
          <label>{{ __('مواقع العمل') }}</label>
          <div class="loc-tabs">
            @foreach ($locations as $location)
              <label class="loc-tab" data-bulk-loc-tab title="{{ $location->name_ar }} · {{ $location->code }} · {{ $location->city ?? '—' }}">
                <input class="bulk-loc" type="checkbox" name="work_locations[]" value="{{ $location->id }}" form="bulk-form">
                <span class="loc-tab-mark" aria-hidden="true">
                  <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-check"></use></svg>
                </span>
                <span class="loc-tab-name">{{ $location->name_ar }}</span>
                <span class="loc-tab-code mono">{{ $location->code }}</span>
              </label>
            @endforeach
          </div>
        </div>

        <div class="form-grid two mt-8">
          <div class="field">
            <label>{{ __('طريقة الإسناد') }}</label>
            <select class="select" name="location_mode" form="bulk-form">
              <option value="append">{{ __('إضافة إلى المواقع الحالية') }}</option>
              <option value="replace">{{ __('استبدال المواقع الحالية') }}</option>
            </select>
          </div>
          <div class="field">
            <label>{{ __('الموقع الأساسي') }}</label>
            <label class="check-row">
              <input type="checkbox" name="make_primary" value="1" form="bulk-form" id="bulk-primary" disabled>
              <span>{{ __('تعيين أول موقع محدد كموقع أساسي') }}</span>
            </label>
          </div>
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-ghost" data-bulk-close>{{ __('إلغاء') }}</button>
        <button type="submit" class="btn btn-primary" form="bulk-form">{{ __('تطبيق على المحددين') }}</button>
      </div>
    </div>
  </div>
@endcan

@push('scripts')
  <script>
    (function () {
      var form = document.getElementById('bulk-form');
      if (!form) return;

      var bar = document.getElementById('bulk-bar');
      var countEl = document.getElementById('bulk-count');
      var modalCount = document.getElementById('bulk-modal-count');
      var all = document.getElementById('bulk-all');
      var modal = document.getElementById('bulk-modal');
      var openBtn = document.getElementById('bulk-open');
      var clearBtn = document.getElementById('bulk-clear');
      var primary = document.getElementById('bulk-primary');
      var checks = Array.prototype.slice.call(document.querySelectorAll('.bulk-check'));
      var locChecks = Array.prototype.slice.call(document.querySelectorAll('.bulk-loc'));

      function selected() {
        return checks.filter(function (box) { return box.checked; });
      }

      function refresh() {
        var total = selected().length;

        if (bar) bar.hidden = total === 0;
        if (countEl) countEl.textContent = total;
        if (modalCount) modalCount.textContent = total;
        if (all) {
          all.checked = total > 0 && total === checks.length;
          all.indeterminate = total > 0 && total < checks.length;
        }

        var anyLocation = locChecks.some(function (box) { return box.checked; });
        if (primary) {
          primary.disabled = !anyLocation;
          if (!anyLocation) primary.checked = false;
        }
      }

      function openModal() {
        if (selected().length === 0) return;
        modal.style.display = 'grid';
        modal.setAttribute('aria-hidden', 'false');
      }

      function closeModal() {
        modal.style.display = 'none';
        modal.setAttribute('aria-hidden', 'true');
      }

      checks.forEach(function (box) { box.addEventListener('change', refresh); });

      if (all) {
        all.addEventListener('change', function () {
          checks.forEach(function (box) { box.checked = all.checked; });
          refresh();
        });
      }

      if (clearBtn) {
        clearBtn.addEventListener('click', function () {
          checks.forEach(function (box) { box.checked = false; });
          if (all) all.checked = false;
          refresh();
        });
      }

      if (openBtn) openBtn.addEventListener('click', openModal);

      var deleteBtn = document.getElementById('bulk-delete');
      var deleteForm = document.getElementById('employee-bulk-delete-form');
      if (deleteBtn && deleteForm) {
        deleteBtn.addEventListener('click', function () {
          var chosen = selected();
          if (chosen.length === 0) return;
          deleteForm.querySelectorAll('input[name="ids[]"]').forEach(function (node) { node.remove(); });
          chosen.forEach(function (box) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = box.value;
            deleteForm.appendChild(input);
          });
          if (deleteForm.requestSubmit) deleteForm.requestSubmit(); else deleteForm.submit();
        });
      }

      document.querySelectorAll('[data-bulk-close]').forEach(function (btn) {
        btn.addEventListener('click', closeModal);
      });

      if (modal) {
        modal.addEventListener('click', function (event) {
          if (event.target === modal) closeModal();
        });
      }

      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal && modal.style.display !== 'none') closeModal();
      });

      locChecks.forEach(function (box) {
        box.addEventListener('change', function () {
          box.closest('.loc-tab').classList.toggle('is-checked', box.checked);
          refresh();
        });
      });

      refresh();
    })();
  </script>
@endpush
@endsection
