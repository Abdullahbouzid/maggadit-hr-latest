@php
  $employee = $employee ?? null;
  $departmentDefault = old('department_id', $employee?->department_id ?? $departments->first()?->id);
  $positionDefault = old('job_position_id', $employee?->job_position_id ?? $positions->first()?->id);
@endphp
<form method="POST" action="{{ $employee ? route('admin.employees.update', $employee) : route('admin.employees.store') }}">
  @csrf
  @if ($employee) @method('PUT') @endif

  <div class="card-title" style="font-size:13px;margin-bottom:10px">{{ __('البيانات الأساسية') }}</div>
  <div class="form-grid three">
    <div class="field"><label>{{ __('الرقم الوظيفي') }}</label><input class="input mono" name="employee_number" value="{{ old('employee_number', $employee?->employee_number ?? $suggestedNumber ?? '') }}" placeholder="EMP-0001" required></div>
    <div class="field"><label>{{ __('الاسم بالعربية') }}</label><input class="input" name="full_name_ar" value="{{ old('full_name_ar', $employee?->full_name_ar) }}" required></div>
    <div class="field"><label>{{ __('الاسم بالإنجليزية') }}</label><input class="input" name="full_name_en" value="{{ old('full_name_en', $employee?->full_name_en) }}"></div>
    <div class="field"><label>{{ __('الهاتف') }}</label><input class="input mono" name="phone" value="{{ old('phone', $employee?->phone) }}"></div>
    <div class="field"><label>{{ __('البريد الإلكتروني') }}</label><input class="input mono" type="email" name="email" value="{{ old('email', $employee?->email) }}"></div>
    <div class="field">
      <label>{{ __('الجنس') }}</label>
      <select class="select" name="gender">
        <option value="">{{ __('بدون') }}</option>
        <option value="male" @selected(old('gender', $employee?->gender?->value) === 'male')>{{ __('ذكر') }}</option>
        <option value="female" @selected(old('gender', $employee?->gender?->value) === 'female')>{{ __('أنثى') }}</option>
      </select>
    </div>
    <div class="field"><label>{{ __('تاريخ التوظيف') }}</label><input class="input mono" type="date" name="hire_date" value="{{ old('hire_date', $employee?->hire_date?->toDateString() ?? now()->toDateString()) }}" required></div>
  </div>

  <div class="divider mt-16"></div>
  <div class="card-title" style="font-size:13px;margin-bottom:10px">{{ __('التنظيم وموقع العمل') }}</div>
  <div class="form-grid three">
    <div class="field">
      <label style="display:flex;align-items:center;justify-content:flex-start;gap:6px">
        <span>{{ __('القسم') }}</span>
        @can('departments.create')
          <button type="button" class="btn btn-ghost btn-icon" style="width:24px;height:24px;border-radius:50%;border:1px solid var(--border)" title="{{ __('إضافة قسم جديد') }}"
                  data-quick-add="department"
                  data-endpoint="{{ route('admin.departments.quick') }}"
                  data-target="department_id"
                  data-title="{{ __('إضافة قسم جديد') }}">
            <svg class="i i-sm"><use href="{{ asset('ui/assets/icons.svg') }}#i-plus"></use></svg>
          </button>
        @endcan
      </label>
      <select class="select" name="department_id" id="department_id">
        @foreach ($departments as $department)
          <option value="{{ $department->id }}" @selected($departmentDefault == $department->id)>{{ $department->name_ar }}</option>
        @endforeach
        @if ($departments->isEmpty())
          <option value="">{{ __('لا توجد أقسام بعد') }}</option>
        @endif
      </select>
    </div>
    <div class="field">
      <label style="display:flex;align-items:center;justify-content:flex-start;gap:6px">
        <span>{{ __('المسمى الوظيفي') }}</span>
        @can('job-positions.create')
          <button type="button" class="btn btn-ghost btn-icon" style="width:24px;height:24px;border-radius:50%;border:1px solid var(--border)" title="{{ __('إضافة مسمى وظيفي جديد') }}"
                  data-quick-add="position"
                  data-endpoint="{{ route('admin.job-positions.quick') }}"
                  data-target="job_position_id"
                  data-department-target="department_id"
                  data-title="{{ __('إضافة مسمى وظيفي جديد') }}">
            <svg class="i i-sm"><use href="{{ asset('ui/assets/icons.svg') }}#i-plus"></use></svg>
          </button>
        @endcan
      </label>
      <select class="select" name="job_position_id" id="job_position_id">
        @foreach ($positions as $position)
          <option value="{{ $position->id }}" @selected($positionDefault == $position->id)>{{ $position->title_ar }}</option>
        @endforeach
        @if ($positions->isEmpty())
          <option value="">{{ __('لا توجد مسميات وظيفية بعد') }}</option>
        @endif
      </select>
    </div>
    <div class="field">
      <label>{{ __('المدير المباشر') }}</label>
      <select class="select" name="manager_id">
        <option value="">{{ __('بدون') }}</option>
        @foreach ($managers as $manager)
          <option value="{{ $manager->id }}" @selected(old('manager_id', $employee?->manager_id) == $manager->id)>{{ $manager->full_name_ar }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label>{{ __('نوع الدوام') }}</label>
      <select class="select" name="employment_type" required>
        @foreach (['full_time' => __('دوام كامل'), 'part_time' => __('دوام جزئي'), 'contract' => __('عقد'), 'remote' => __('عن بُعد')] as $value => $label)
          <option value="{{ $value }}" @selected(old('employment_type', $employee?->employment_type?->value ?? 'full_time') === $value)>{{ $label }}</option>
        @endforeach
      </select>
    </div>
  </div>

  <div class="field mt-16">
    <label>{{ __('مواقع العمل المسندة') }}</label>
    <input type="hidden" name="locations_submitted" value="1">
    <div class="loc-tabs" data-loc-pick>
      @php($selectedLocationIds = collect(old('work_locations', $assignedLocationIds ?? []))->map(fn ($id) => (int) $id)->all())
      @php($primaryLocation = old('primary_location_id', $primaryLocationId ?? null))
      @forelse ($locations as $location)
        @php($isChecked = in_array($location->id, $selectedLocationIds, true))
        @php($isPrimary = $primaryLocation == $location->id)
        <label class="loc-tab @if ($isChecked) is-checked @endif @if ($isPrimary) is-primary @endif" data-loc-tab
               title="{{ $location->name_ar }} · {{ $location->code }} · {{ $location->city ?? '—' }} · {{ $location->geofence_radius_m.' '.__('م') }}">
          <input class="loc-pick-check" type="checkbox" name="work_locations[]" value="{{ $location->id }}" @checked($isChecked)>
          <span class="loc-tab-mark" aria-hidden="true">
            <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-check"></use></svg>
          </span>
          <span class="loc-tab-name">{{ $location->name_ar }}</span>
          <span class="loc-tab-code mono">{{ $location->code }}</span>
          <span class="loc-tab-star" data-primary-toggle title="{{ __('تعيين كموقع أساسي') }}">
            <input type="radio" name="primary_location_id" value="{{ $location->id }}" @checked($isPrimary) @disabled(! $isChecked)>
            <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-star"></use></svg>
          </span>
        </label>
      @empty
        <div class="muted small">{{ __('لا توجد مواقع عمل — أضف موقعاً من صفحة «مواقع العمل» أولاً.') }}</div>
      @endforelse
    </div>
    <div class="hint small muted mt-8">{{ __('يمكن اختيار أكثر من موقع — تُقبل البصمة من أي موقع مسند ضمن نطاقه الجغرافي. الموقع «الأساسي» هو موقع التقارير والافتراضي.') }}</div>
    <div class="field-error" data-error-for="work_locations">{{ $errors->first('work_locations') }}</div>
  </div>

  <div class="divider mt-16"></div>
  <div class="card-title" style="font-size:13px;margin-bottom:10px">{{ __('الحالة الوظيفية') }}</div>
  <div class="form-grid three">
    <div class="field">
      <label>{{ __('الحالة') }}</label>
      <select class="select" name="status" required>
        @foreach ($statuses as $status)
          <option value="{{ $status->value }}" @selected(old('status', $employee?->status?->value ?? 'active') === $status->value)>{{ $status->getLabel() }}</option>
        @endforeach
      </select>
    </div>
  </div>

  <div class="field mt-8"><label>{{ __('ملاحظات') }}</label><textarea class="input" name="notes" rows="3">{{ old('notes', $employee?->notes) }}</textarea></div>

  <div class="divider mt-16"></div>
  <div class="card-title" style="font-size:13px;margin-bottom:4px">{{ __('حساب الدخول للتطبيق') }}</div>

  @if (! $employee)
    <div class="small muted" style="margin-bottom:10px">{{ __('يُنشأ الحساب مع الموظف في خطوة واحدة: يسجّل الدخول في التطبيق بالرقم الوظيفي وكلمة المرور.') }}</div>
    <div class="switch-line">
      <label class="switch">
        <input type="checkbox" name="create_account" value="1" id="create_account" @checked(old('create_account', true))>
        <span class="track"></span>
      </label>
      <div>
        <b>{{ __('إنشاء حساب دخول الآن') }}</b>
        <div class="small muted">{{ __('ألغِ التحديد إذا كان الموظف لن يستخدم التطبيق بعد.') }}</div>
      </div>
    </div>

    <div class="form-grid three mt-10" id="account-fields">
      <div class="field">
        <label>{{ __('بريد الدخول') }}</label>
        <input class="input mono" type="email" name="account_email" id="account_email" value="{{ old('account_email', old('email')) }}" placeholder="name@maggadit.ly">
        <div class="field-error" data-error-for="account_email">{{ $errors->first('account_email') }}</div>
      </div>
      <div class="field">
        <label>{{ __('كلمة المرور') }}</label>
        <div class="row" style="gap:6px;flex-wrap:nowrap">
          <input class="input mono" type="text" name="account_password" id="account_password" value="{{ old('account_password', $suggestedPassword) }}" minlength="8" style="flex:1;min-width:0">
          <button type="button" class="btn btn-ghost btn-sm" data-gen-password style="flex:none">{{ __('توليد') }}</button>
        </div>
        <div class="field-error" data-error-for="account_password">{{ $errors->first('account_password') }}</div>
        <div class="small muted" style="margin-top:4px">{{ __('٨ أحرف على الأقل. سلّمها للموظف بطريقة آمنة واطلب تغييرها لاحقاً.') }}</div>
      </div>
      <div class="field">
        <label>{{ __('دور الحساب') }}</label>
        <select class="select" name="account_role">
          @foreach (($roles ?? collect()) as $role)
            <option value="{{ $role['name'] }}" @selected(old('account_role', 'employee') === $role['name'])>{{ $role['label'] }}</option>
          @endforeach
        </select>
        <div class="small muted" style="margin-top:4px">{{ __('الافتراضي: موظف — يرى بياناته فقط.') }}</div>
      </div>
    </div>
  @elseif ($account)
    <div class="account-strip">
      <div>
        <div class="p-name">{{ $account->email }}</div>
        <div class="small muted">
          {{ $account->roles->pluck('name')->implode(', ') ?: __('بدون دور') }}
          · {{ $account->is_active ? __('نشط') : __('موقوف') }}
          @if ($account->last_login_at) · {{ __('آخر دخول') }} {{ $account->last_login_at->diffForHumans() }} @endif
        </div>
      </div>
      <span class="badge {{ $account->is_active ? 'b-success' : 'b-neutral' }}">{{ $account->is_active ? __('الحساب يعمل') : __('الحساب موقوف') }}</span>
    </div>
    <div class="form-grid three mt-10">
      <div class="field">
        <label>{{ __('إعادة تعيين كلمة المرور') }}</label>
        <input class="input mono" type="text" name="reset_password" value="" minlength="8" placeholder="{{ __('اتركه فارغاً للإبقاء عليها') }}">
        <div class="small muted" style="margin-top:4px">{{ __('عند التعيين تُلغى جلسات التطبيق الحالية لهذا الموظف.') }}</div>
      </div>
    </div>
  @else
    <div class="form-alert" style="margin-top:8px">{{ __('لا يوجد حساب دخول لهذا الموظف. يمكن إنشاؤه من صفحة «المستخدمون» أو بحذف الموظف وإعادة إضافته مع الحساب.') }}</div>
  @endif

  <div class="row mt-16">
    <button class="btn btn-primary" type="submit">{{ $employee ? __('حفظ التعديلات') : __('إضافة الموظف') }}</button>
    <a class="btn btn-ghost" href="{{ $employee ? route('admin.employees.show', $employee) : route('admin.employees.index') }}">{{ __('إلغاء') }}</a>
  </div>
</form>

<div class="modal-backdrop" id="quick-add-modal" style="display:none" aria-hidden="true">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="quick-add-title">
    <div class="modal-head"><div class="card-title" id="quick-add-title">{{ __('إضافة سريعة') }}</div></div>
    <div class="modal-body">
      <div class="field"><label>{{ __('الاسم بالعربية') }}</label><input class="input" id="quick-add-name-ar"></div>
      <div class="field mt-8"><label>{{ __('الاسم بالإنجليزية') }}</label><input class="input mono" id="quick-add-name-en"></div>
      <div class="form-alert" id="quick-add-error" style="display:none"></div>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn btn-ghost" data-quick-add-close>{{ __('إلغاء') }}</button>
      <button type="button" class="btn btn-primary" id="quick-add-save">{{ __('إضافة') }}</button>
    </div>
  </div>
</div>

@push('scripts')
  <script>
    (function () {
      var backdrop = document.getElementById('quick-add-modal');
      if (!backdrop) return;

      var titleEl = document.getElementById('quick-add-title');
      var nameAr = document.getElementById('quick-add-name-ar');
      var nameEn = document.getElementById('quick-add-name-en');
      var errorBox = document.getElementById('quick-add-error');
      var saveBtn = document.getElementById('quick-add-save');
      var active = null;

      function openModal(btn) {
        active = btn;
        titleEl.textContent = btn.dataset.title || @json(__('إضافة سريعة'));
        nameAr.value = '';
        nameEn.value = '';
        errorBox.style.display = 'none';
        errorBox.textContent = '';
        backdrop.style.display = 'grid';
        nameAr.focus();
      }

      function closeModal() {
        backdrop.style.display = 'none';
        active = null;
      }

      document.querySelectorAll('[data-quick-add]').forEach(function (btn) {
        btn.addEventListener('click', function () { openModal(btn); });
      });

      document.querySelectorAll('[data-quick-add-close]').forEach(function (btn) {
        btn.addEventListener('click', closeModal);
      });

      backdrop.addEventListener('click', function (event) {
        if (event.target === backdrop) closeModal();
      });

      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && backdrop.style.display !== 'none') closeModal();
      });

      saveBtn.addEventListener('click', function () {
        if (!active) return;

        var payload = {
          name_ar: nameAr.value.trim(),
          name_en: nameEn.value.trim()
        };

        if (active.dataset.departmentTarget) {
          var departmentSelect = document.getElementById(active.dataset.departmentTarget);
          if (departmentSelect && departmentSelect.value) {
            payload.department_id = departmentSelect.value;
          }
        }

        saveBtn.disabled = true;
        errorBox.style.display = 'none';

        fetch(active.dataset.endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
              ? document.querySelector('meta[name="csrf-token"]').content
              : @json(csrf_token())
          },
          body: JSON.stringify(payload)
        }).then(function (response) {
          return response.json().catch(function () { return {}; }).then(function (body) {
            if (!response.ok) {
              var errors = body.errors || {};
              var first = errors.name_ar || errors.name_en || errors.department_id;
              throw new Error((first && first[0]) || body.message || @json(__('تعذّر إضافة السجل.')));
            }
            return body;
          });
        }).then(function (body) {
          var select = document.getElementById(active.dataset.target);
          if (select && body.id) {
            var option = document.createElement('option');
            option.value = body.id;
            option.textContent = body.name;
            select.appendChild(option);
            select.value = body.id;
          }
          closeModal();
        }).catch(function (error) {
          errorBox.textContent = error.message;
          errorBox.style.display = 'block';
        }).finally(function () {
          saveBtn.disabled = false;
        });
      });
    })();
  </script>

  <script>
    (function () {
      var toggle = document.getElementById('create_account');
      var panel = document.getElementById('account-fields');
      var email = document.getElementById('account_email');
      var employeeEmail = document.querySelector('input[name="email"]');
      var password = document.getElementById('account_password');

      function refresh() {
        if (!toggle || !panel) return;
        panel.style.display = toggle.checked ? '' : 'none';
      }

      if (toggle) {
        toggle.addEventListener('change', refresh);
        refresh();
      }

      if (employeeEmail && email) {
        employeeEmail.addEventListener('blur', function () {
          if (!email.value && employeeEmail.value) email.value = employeeEmail.value;
        });
      }

      var generate = document.querySelector('[data-gen-password]');
      if (generate && password) {
        generate.addEventListener('click', function () {
          var alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
          var value = '';
          for (var i = 0; i < 10; i++) {
            value += alphabet.charAt(Math.floor(Math.random() * alphabet.length));
          }
          password.value = value;
          password.focus();
          password.select();
        });
      }
    })();
  </script>

  <script>
    (function () {
      var panel = document.querySelector('[data-loc-pick]');
      if (!panel) return;

      var tabs = Array.prototype.slice.call(panel.querySelectorAll('[data-loc-tab]'));

      function radioOf(tab) { return tab.querySelector('input[type="radio"]'); }
      function boxOf(tab) { return tab.querySelector('input[type="checkbox"]'); }

      function refresh() {
        var checked = tabs.filter(function (tab) { return boxOf(tab).checked; });

        tabs.forEach(function (tab) {
          radioOf(tab).disabled = !boxOf(tab).checked;
          tab.classList.toggle('is-checked', boxOf(tab).checked);
        });

        var primary = checked.filter(function (tab) { return radioOf(tab).checked; })[0];
        if (checked.length && !primary) {
          primary = checked[0];
          radioOf(primary).checked = true;
        }

        tabs.forEach(function (tab) { tab.classList.toggle('is-primary', tab === primary); });
      }

      tabs.forEach(function (tab) {
        boxOf(tab).addEventListener('change', refresh);
        radioOf(tab).addEventListener('change', refresh);
      });

      panel.querySelectorAll('[data-primary-toggle]').forEach(function (star) {
        star.addEventListener('click', function (event) {
          event.preventDefault();
          event.stopPropagation();
          var tab = star.closest('[data-loc-tab]');
          boxOf(tab).checked = true;
          radioOf(tab).checked = true;
          refresh();
        });
      });

      refresh();
    })();
  </script>
@endpush
