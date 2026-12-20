<?php ($announcement = $announcement ?? null); ?>
<form method="POST" action="<?php echo e($announcement ? route('admin.announcements.update', $announcement) : route('admin.announcements.store')); ?>">
  <?php echo csrf_field(); ?>
  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($announcement): ?> <?php echo method_field('PUT'); ?> <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($errors->any()): ?>
    <div class="card mb-16" style="border-color:var(--danger-500);background:var(--danger-100)">
      <ul style="margin:0;padding-inline-start:18px;color:var(--danger-600)">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <li><?php echo e($error); ?></li>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </ul>
    </div>
  <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

  <div class="form-grid three">
    <div class="field">
      <label><?php echo e(__('عنوان الإعلان بالعربية')); ?></label>
      <input class="input" name="title_ar" value="<?php echo e(old('title_ar', $announcement?->title_ar)); ?>" required>
    </div>
    <div class="field">
      <label><?php echo e(__('العنوان بالإنجليزية')); ?></label>
      <input class="input" name="title_en" value="<?php echo e(old('title_en', $announcement?->title_en)); ?>">
    </div>
    <div class="field">
      <label><?php echo e(__('نوع الإجازة')); ?></label>
      <select class="select" name="leave_type_id">
        <option value=""><?php echo e(__('بدون نوع (إعلان فقط)')); ?></option>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $leaveTypes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($type->id); ?>" <?php if((int) old('leave_type_id', $announcement?->leave_type_id) === $type->id): echo 'selected'; endif; ?>><?php echo e($type->name_ar); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </select>
    </div>
    <div class="field">
      <label><?php echo e(__('من تاريخ')); ?></label>
      <input class="input mono" type="date" name="start_date" value="<?php echo e(old('start_date', $announcement?->start_date?->toDateString())); ?>" required>
    </div>
    <div class="field">
      <label><?php echo e(__('إلى تاريخ')); ?></label>
      <input class="input mono" type="date" name="end_date" value="<?php echo e(old('end_date', $announcement?->end_date?->toDateString())); ?>" required>
    </div>
    <div class="field">
      <label><?php echo e(__('ملاحظات داخلية')); ?></label>
      <input class="input" name="notes" value="<?php echo e(old('notes', $announcement?->notes)); ?>">
    </div>
  </div>

  <div class="form-grid two mt-8">
    <div class="field">
      <label><?php echo e(__('نص الإعلان بالعربية')); ?></label>
      <textarea class="input" name="body_ar" rows="3"><?php echo e(old('body_ar', $announcement?->body_ar)); ?></textarea>
    </div>
    <div class="field">
      <label><?php echo e(__('نص الإعلان بالإنجليزية')); ?></label>
      <textarea class="input" name="body_en" rows="3"><?php echo e(old('body_en', $announcement?->body_en)); ?></textarea>
    </div>
  </div>

  <div class="field mt-8">
    <label><?php echo e(__('الفئة المستهدفة')); ?></label>
    <select class="select" name="target_type" id="announcement-target">
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = ['all' => __('جميع الموظفين'), 'departments' => __('أقسام محددة'), 'employees' => __('موظفون محددون')]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <option value="<?php echo e($value); ?>" <?php if(old('target_type', $announcement?->target_type ?? 'all') === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </select>
  </div>

  <div class="form-grid two mt-8" id="announcement-departments">
    <div class="field">
      <label><?php echo e(__('الأقسام')); ?></label>
      <select class="select" name="departments[]" multiple size="6">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $departments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $department): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($department->id); ?>" <?php if(in_array($department->id, old('departments', $announcement?->departments->pluck('id')->all() ?? []))): echo 'selected'; endif; ?>><?php echo e($department->name_ar); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </select>
    </div>
    <div class="field">
      <label><?php echo e(__('الموظفون')); ?></label>
      <select class="select" name="employees[]" multiple size="6">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $employee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($employee->id); ?>" <?php if(in_array($employee->id, old('employees', $announcement?->employees->pluck('id')->all() ?? []))): echo 'selected'; endif; ?>>
            <?php echo e($employee->employee_number); ?> — <?php echo e($employee->full_name_ar); ?>

          </option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </select>
    </div>
  </div>

  <div class="row wrap mt-16" style="gap:18px">
    <label class="small" style="display:flex;gap:6px;align-items:center">
      <input type="checkbox" name="marks_attendance" value="1" <?php if(old('marks_attendance', $announcement?->marks_attendance ?? true)): echo 'checked'; endif; ?> style="accent-color:var(--brand-500);width:16px;height:16px">
      <?php echo e(__('تسجيل الأيام كإجازة في سجل الحضور')); ?>

    </label>
    <label class="small" style="display:flex;gap:6px;align-items:center">
      <input type="checkbox" name="as_holiday" value="1" <?php if(old('as_holiday', $announcement?->as_holiday)): echo 'checked'; endif; ?> style="accent-color:var(--brand-500);width:16px;height:16px">
      <?php echo e(__('تسجيلها كعطلة رسمية بدل إجازة')); ?>

    </label>
    <label class="small" style="display:flex;gap:6px;align-items:center">
      <input type="checkbox" name="deducts_balance" value="1" <?php if(old('deducts_balance', $announcement?->deducts_balance)): echo 'checked'; endif; ?> style="accent-color:var(--brand-500);width:16px;height:16px">
      <?php echo e(__('خصم المدة من رصيد نوع الإجازة')); ?>

    </label>
    <label class="small" style="display:flex;gap:6px;align-items:center">
      <input type="checkbox" name="notify_employees" value="1" <?php if(old('notify_employees', $announcement?->notify_employees ?? true)): echo 'checked'; endif; ?> style="accent-color:var(--brand-500);width:16px;height:16px">
      <?php echo e(__('إرسال إشعار لكل موظف مستهدف')); ?>

    </label>
  </div>

  <p class="small muted mt-8">
    <?php echo e(__('لا تُعدَّل سجلات الحضور الموجودة مسبقاً (بصمة أو إجازة معتمدة)؛ يُسجَّل الإعلان فقط للأيام الفارغة وأيام الدوام.')); ?>

  </p>

  <div class="row mt-16">
    <button class="btn btn-primary" type="submit"><?php echo e($announcement ? __('حفظ التعديلات') : __('نشر الإعلان')); ?></button>
    <a class="btn btn-ghost" href="<?php echo e($announcement ? route('admin.announcements.show', $announcement) : route('admin.announcements.index')); ?>"><?php echo e(__('إلغاء')); ?></a>
  </div>
</form>

<script>
  (function () {
    const target = document.getElementById('announcement-target');
    const block = document.getElementById('announcement-departments');
    if (!target || !block) return;
    const sync = () => { block.style.display = target.value === 'all' ? 'none' : ''; };
    target.addEventListener('change', sync);
    sync();
  })();
</script>
<?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/announcements/_form.blade.php ENDPATH**/ ?>