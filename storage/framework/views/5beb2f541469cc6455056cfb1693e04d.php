<?php ($employee = $employee ?? null); ?>
<form method="POST" action="<?php echo e($employee ? route('admin.employees.update', $employee) : route('admin.employees.store')); ?>">
  <?php echo csrf_field(); ?>
  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($employee): ?> <?php echo method_field('PUT'); ?> <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

  <div class="card-title" style="font-size:13px;margin-bottom:10px"><?php echo e(__('البيانات الأساسية')); ?></div>
  <div class="form-grid three">
    <div class="field"><label><?php echo e(__('الرقم الوظيفي')); ?></label><input class="input mono" name="employee_number" value="<?php echo e(old('employee_number', $employee?->employee_number)); ?>" required></div>
    <div class="field"><label><?php echo e(__('الاسم بالعربية')); ?></label><input class="input" name="full_name_ar" value="<?php echo e(old('full_name_ar', $employee?->full_name_ar)); ?>" required></div>
    <div class="field"><label><?php echo e(__('الاسم بالإنجليزية')); ?></label><input class="input" name="full_name_en" value="<?php echo e(old('full_name_en', $employee?->full_name_en)); ?>"></div>
    <div class="field"><label><?php echo e(__('الهاتف')); ?></label><input class="input mono" name="phone" value="<?php echo e(old('phone', $employee?->phone)); ?>"></div>
    <div class="field"><label><?php echo e(__('البريد الإلكتروني')); ?></label><input class="input mono" type="email" name="email" value="<?php echo e(old('email', $employee?->email)); ?>"></div>
    <div class="field"><label><?php echo e(__('الرقم الوطني')); ?></label><input class="input mono" name="national_id" value="<?php echo e(old('national_id', $employee?->national_id)); ?>"></div>
    <div class="field">
      <label><?php echo e(__('الجنس')); ?></label>
      <select class="select" name="gender">
        <option value=""><?php echo e(__('بدون')); ?></option>
        <option value="male" <?php if(old('gender', $employee?->gender?->value) === 'male'): echo 'selected'; endif; ?>><?php echo e(__('ذكر')); ?></option>
        <option value="female" <?php if(old('gender', $employee?->gender?->value) === 'female'): echo 'selected'; endif; ?>><?php echo e(__('أنثى')); ?></option>
      </select>
    </div>
    <div class="field"><label><?php echo e(__('تاريخ الميلاد')); ?></label><input class="input mono" type="date" name="birth_date" value="<?php echo e(old('birth_date', $employee?->birth_date?->toDateString())); ?>"></div>
    <div class="field"><label><?php echo e(__('تاريخ التوظيف')); ?></label><input class="input mono" type="date" name="hire_date" value="<?php echo e(old('hire_date', $employee?->hire_date?->toDateString() ?? now()->toDateString())); ?>" required></div>
  </div>

  <div class="divider mt-16"></div>
  <div class="card-title" style="font-size:13px;margin-bottom:10px"><?php echo e(__('التنظيم وموقع العمل')); ?></div>
  <div class="form-grid three">
    <div class="field">
      <label><?php echo e(__('القسم')); ?></label>
      <select class="select" name="department_id">
        <option value=""><?php echo e(__('بدون')); ?></option>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $departments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $department): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($department->id); ?>" <?php if(old('department_id', $employee?->department_id) == $department->id): echo 'selected'; endif; ?>><?php echo e($department->name_ar); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </select>
    </div>
    <div class="field">
      <label><?php echo e(__('المسمى الوظيفي')); ?></label>
      <select class="select" name="job_position_id">
        <option value=""><?php echo e(__('بدون')); ?></option>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $positions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $position): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($position->id); ?>" <?php if(old('job_position_id', $employee?->job_position_id) == $position->id): echo 'selected'; endif; ?>><?php echo e($position->title_ar); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </select>
    </div>
    <div class="field">
      <label><?php echo e(__('موقع العمل')); ?></label>
      <select class="select" name="work_location_id">
        <option value=""><?php echo e(__('بدون')); ?></option>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $locations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $location): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($location->id); ?>" <?php if(old('work_location_id', $employee?->work_location_id) == $location->id): echo 'selected'; endif; ?>><?php echo e($location->name_ar); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </select>
    </div>
    <div class="field">
      <label><?php echo e(__('جدول الدوام')); ?></label>
      <select class="select" name="work_schedule_id">
        <option value=""><?php echo e(__('بدون')); ?></option>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $schedules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $schedule): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($schedule->id); ?>" <?php if(old('work_schedule_id', $employee?->work_schedule_id) == $schedule->id): echo 'selected'; endif; ?>><?php echo e($schedule->name); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </select>
    </div>
    <div class="field">
      <label><?php echo e(__('المدير المباشر')); ?></label>
      <select class="select" name="manager_id">
        <option value=""><?php echo e(__('بدون')); ?></option>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $managers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $manager): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($manager->id); ?>" <?php if(old('manager_id', $employee?->manager_id) == $manager->id): echo 'selected'; endif; ?>><?php echo e($manager->full_name_ar); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </select>
    </div>
    <div class="field">
      <label><?php echo e(__('نوع الدوام')); ?></label>
      <select class="select" name="employment_type" required>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = ['full_time' => __('دوام كامل'), 'part_time' => __('دوام جزئي'), 'contract' => __('عقد'), 'remote' => __('عن بُعد')]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($value); ?>" <?php if(old('employment_type', $employee?->employment_type?->value ?? 'full_time') === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </select>
    </div>
  </div>

  <div class="divider mt-16"></div>
  <div class="card-title" style="font-size:13px;margin-bottom:10px"><?php echo e(__('أوقات الدوام والحالة')); ?></div>
  <div class="form-grid three">
    <div class="field"><label><?php echo e(__('ساعات العمل اليومية')); ?></label><input class="input mono" type="number" step="0.5" min="1" max="24" name="daily_hours" value="<?php echo e(old('daily_hours', $employee?->daily_hours ?? 8)); ?>" required></div>
    <div class="field"><label><?php echo e(__('بداية الدوام')); ?></label><input class="input mono" type="time" name="start_time" value="<?php echo e(old('start_time', $employee?->start_time ? substr((string) $employee->start_time, 0, 5) : '08:00')); ?>" required></div>
    <div class="field"><label><?php echo e(__('نهاية الدوام')); ?></label><input class="input mono" type="time" name="end_time" value="<?php echo e(old('end_time', $employee?->end_time ? substr((string) $employee->end_time, 0, 5) : '16:00')); ?>" required></div>
    <div class="field"><label><?php echo e(__('فترة السماح (دقائق)')); ?></label><input class="input mono" type="number" min="0" max="120" name="grace_minutes" value="<?php echo e(old('grace_minutes', $employee?->grace_minutes ?? 15)); ?>" required></div>
    <div class="field">
      <label><?php echo e(__('الحالة')); ?></label>
      <select class="select" name="status" required>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($status->value); ?>" <?php if(old('status', $employee?->status?->value ?? 'active') === $status->value): echo 'selected'; endif; ?>><?php echo e($status->getLabel()); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </select>
    </div>
    <div class="field"><label><?php echo e(__('تاريخ انتهاء الخدمة')); ?></label><input class="input mono" type="date" name="termination_date" value="<?php echo e(old('termination_date', $employee?->termination_date?->toDateString())); ?>"></div>
  </div>

  <div class="field mt-8"><label><?php echo e(__('ملاحظات')); ?></label><textarea class="input" name="notes" rows="3"><?php echo e(old('notes', $employee?->notes)); ?></textarea></div>

  <div class="row mt-16">
    <button class="btn btn-primary" type="submit"><?php echo e($employee ? __('حفظ التعديلات') : __('إضافة الموظف')); ?></button>
    <a class="btn btn-ghost" href="<?php echo e($employee ? route('admin.employees.show', $employee) : route('admin.employees.index')); ?>"><?php echo e(__('إلغاء')); ?></a>
  </div>
</form>
<?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/employees/_form.blade.php ENDPATH**/ ?>