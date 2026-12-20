<?php ($shift = $shift ?? null); ?>
<form method="POST" action="<?php echo e($shift ? route('admin.shifts.update', $shift) : route('admin.shifts.store')); ?>">
  <?php echo csrf_field(); ?>
  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($shift): ?> <?php echo method_field('PUT'); ?> <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
  <div class="form-grid three">
    <div class="field">
      <label><?php echo e(__('الجدول التابع')); ?></label>
      <select class="select" name="work_schedule_id" required>
        <option value=""><?php echo e(__('اختر الجدول')); ?></option>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $schedules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $schedule): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($schedule->id); ?>" <?php if((int) old('work_schedule_id', $shift?->work_schedule_id ?? $scheduleId ?? 0) === $schedule->id): echo 'selected'; endif; ?>><?php echo e($schedule->name); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </select>
    </div>
    <div class="field"><label><?php echo e(__('اسم النوع')); ?></label><input class="input" name="name" value="<?php echo e(old('name', $shift?->name)); ?>" placeholder="<?php echo e(__('صباحي')); ?>" required></div>
    <div class="field">
      <label><?php echo e(__('الحالة')); ?></label>
      <label class="row" style="gap:8px;align-items:center;height:42px">
        <input type="checkbox" name="is_active" value="1" <?php if(old('is_active', $shift?->is_active ?? true)): echo 'checked'; endif; ?> style="accent-color:var(--brand-500);width:16px;height:16px"> <?php echo e(__('مفعّل')); ?>

      </label>
    </div>
    <div class="field"><label><?php echo e(__('من')); ?></label><input class="input mono" type="time" name="start_time" value="<?php echo e(old('start_time', $shift?->start_time ? substr((string) $shift->start_time, 0, 5) : '08:00')); ?>" required></div>
    <div class="field"><label><?php echo e(__('إلى')); ?></label><input class="input mono" type="time" name="end_time" value="<?php echo e(old('end_time', $shift?->end_time ? substr((string) $shift->end_time, 0, 5) : '16:00')); ?>" required></div>
  </div>
  <div class="row between mt-16">
    <button class="btn btn-primary" type="submit"><?php echo e($shift ? __('حفظ التعديلات') : __('إضافة النوع')); ?></button>
    <a class="btn btn-ghost" href="<?php echo e($shift ? route('admin.schedules.show', $shift->work_schedule_id) : route('admin.schedules.index')); ?>"><?php echo e(__('إلغاء')); ?></a>
  </div>
</form>
<?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/shifts/_form.blade.php ENDPATH**/ ?>