<?php ($schedule = $schedule ?? null); ?>
<form method="POST" action="<?php echo e($schedule ? route('admin.schedules.update', $schedule) : route('admin.schedules.store')); ?>">
  <?php echo csrf_field(); ?>
  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($schedule): ?> <?php echo method_field('PUT'); ?> <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

  <div class="form-grid three">
    <div class="field"><label><?php echo e(__('اسم الجدول')); ?></label><input class="input" name="name" value="<?php echo e(old('name', $schedule?->name)); ?>" placeholder="<?php echo e(__('دوام إداري صباحي')); ?>" required></div>
    <div class="field"><label><?php echo e(__('الاسم بالإنجليزية')); ?></label><input class="input" name="name_en" value="<?php echo e(old('name_en', $schedule?->name_en)); ?>" placeholder="Morning Shift"></div>
    <div class="field"><label><?php echo e(__('الرمز')); ?></label><input class="input mono" name="code" value="<?php echo e(old('code', $schedule?->code)); ?>" placeholder="MOR"></div>
    <div class="field">
      <label><?php echo e(__('نوع الدوام')); ?></label>
      <select class="select" name="type" required>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = ['fixed' => __('دوام ثابت'), 'shift' => __('ورديات'), 'flexible' => __('دوام مرن')]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($value); ?>" <?php if(old('type', $schedule?->type?->value ?? 'fixed') === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </select>
    </div>
    <div class="field"><label><?php echo e(__('ساعات العمل اليومية')); ?></label><input class="input mono" type="number" step="0.25" min="1" max="24" name="daily_hours" value="<?php echo e(old('daily_hours', $schedule?->daily_hours ?? 8)); ?>" required></div>
    <div class="field"><label><?php echo e(__('فترة السماح (دقائق)')); ?></label><input class="input mono" type="number" min="0" max="180" name="grace_minutes" value="<?php echo e(old('grace_minutes', $schedule?->grace_minutes ?? 15)); ?>" required></div>
    <div class="field"><label><?php echo e(__('بداية الدوام')); ?></label><input class="input mono" type="time" name="start_time" value="<?php echo e(old('start_time', $schedule?->start_time ? substr((string) $schedule->start_time, 0, 5) : '08:00')); ?>" required></div>
    <div class="field"><label><?php echo e(__('نهاية الدوام')); ?></label><input class="input mono" type="time" name="end_time" value="<?php echo e(old('end_time', $schedule?->end_time ? substr((string) $schedule->end_time, 0, 5) : '16:00')); ?>" required></div>
    <div class="field"><label><?php echo e(__('الاستراحة (دقائق)')); ?></label><input class="input mono" type="number" min="0" max="300" name="break_minutes" value="<?php echo e(old('break_minutes', $schedule?->break_minutes ?? 60)); ?>" required></div>
  </div>

  <div class="divider mt-16"></div>
  <div class="card-title" style="font-size:13px;margin-bottom:10px"><?php echo e(__('وقت البصمة والسياسات')); ?></div>
  <div class="form-grid">
    <div class="field"><label><?php echo e(__('بداية وقت البصمة (حضور)')); ?></label><input class="input mono" type="time" name="punch_in_from" value="<?php echo e(old('punch_in_from', $schedule?->punch_in_from ? substr((string) $schedule->punch_in_from, 0, 5) : '')); ?>"></div>
    <div class="field"><label><?php echo e(__('نهاية وقت البصمة (حضور)')); ?></label><input class="input mono" type="time" name="punch_in_to" value="<?php echo e(old('punch_in_to', $schedule?->punch_in_to ? substr((string) $schedule->punch_in_to, 0, 5) : '')); ?>"></div>
    <div class="field"><label><?php echo e(__('بداية وقت بصمة الانصراف')); ?></label><input class="input mono" type="time" name="punch_out_from" value="<?php echo e(old('punch_out_from', $schedule?->punch_out_from ? substr((string) $schedule->punch_out_from, 0, 5) : '')); ?>"></div>
    <div class="field"><label><?php echo e(__('نهاية وقت بصمة الانصراف')); ?></label><input class="input mono" type="time" name="punch_out_to" value="<?php echo e(old('punch_out_to', $schedule?->punch_out_to ? substr((string) $schedule->punch_out_to, 0, 5) : '')); ?>"></div>
    <div class="field"><label><?php echo e(__('سماح الانصراف المبكر (دقائق)')); ?></label><input class="input mono" type="number" min="0" max="180" name="early_leave_grace_minutes" value="<?php echo e(old('early_leave_grace_minutes', $schedule?->early_leave_grace_minutes ?? 0)); ?>"></div>
    <div class="field"><label><?php echo e(__('الحد الأدنى للعمل الإضافي (دقائق)')); ?></label><input class="input mono" type="number" min="0" max="240" name="overtime_minimum_minutes" value="<?php echo e(old('overtime_minimum_minutes', $schedule?->overtime_minimum_minutes ?? config('hr.attendance.overtime_minimum_minutes', 30))); ?>"></div>
    <div class="field"><label><?php echo e(__('ملاحظات')); ?></label><input class="input" name="notes" value="<?php echo e(old('notes', $schedule?->notes)); ?>"></div>
    <div class="field">
      <label><?php echo e(__('خيارات')); ?></label>
      <div class="row wrap" style="gap:14px;height:42px;align-items:center">
        <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="is_default" value="1" <?php if(old('is_default', $schedule?->is_default)): echo 'checked'; endif; ?> style="accent-color:var(--brand-500);width:16px;height:16px"> <?php echo e(__('افتراضي')); ?></label>
        <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="is_active" value="1" <?php if(old('is_active', $schedule?->is_active ?? true)): echo 'checked'; endif; ?> style="accent-color:var(--brand-500);width:16px;height:16px"> <?php echo e(__('مفعّل')); ?></label>
      </div>
    </div>
  </div>
  <div class="window-legend">
    <span><?php echo e(__('• لا يُقبل الحضور قبل «بداية وقت البصمة» ولا بعد «نهايتها»، ويُحسب التأخير تلقائياً بعد فترة السماح.')); ?></span>
    <span><?php echo e(__('• تجاوز «نهاية وقت بصمة الانصراف» يمنع التسجيل ويوجب تسجيلاً يدوياً من الإدارة.')); ?></span>
  </div>

  <div class="divider mt-16"></div>
  <div class="row between" style="align-items:center;margin-bottom:10px">
    <div class="card-title" style="font-size:13px"><?php echo e(__('أيام العمل والأوقات لكل يوم')); ?></div>
    <div class="small muted"><?php echo e(__('أي يوم بدون علامة = راحة أسبوعية. الجمعة والسبت يومان عاديان إن فعّلتهما.')); ?></div>
  </div>

  <div class="row wrap" style="gap:8px;margin-bottom:10px;align-items:center">
    <span class="small muted"><?php echo e(__('اختيار سريع:')); ?></span>
    <button type="button" class="btn btn-ghost btn-sm" data-day-preset="0,1,2,3,4"><?php echo e(__('الأحد – الخميس')); ?></button>
    <button type="button" class="btn btn-ghost btn-sm" data-day-preset="6,0,1,2,3,4"><?php echo e(__('السبت – الخميس')); ?></button>
    <button type="button" class="btn btn-ghost btn-sm" data-day-preset="1,2,3,4,5"><?php echo e(__('الإثنين – الجمعة')); ?></button>
    <button type="button" class="btn btn-ghost btn-sm" data-day-preset="0,1,2,3,4,5,6"><?php echo e(__('كل الأيام (٧)')); ?></button>
  </div>

  <div class="table-wrap">
    <table class="tbl day-grid">
      <thead>
        <tr>
          <th><?php echo e(__('اليوم')); ?></th><th><?php echo e(__('دوام')); ?></th><th><?php echo e(__('من')); ?></th><th><?php echo e(__('إلى')); ?></th><th><?php echo e(__('سماح')); ?></th><th><?php echo e(__('استراحة')); ?></th>
          <th><?php echo e(__('بصمة من')); ?></th><th><?php echo e(__('بصمة إلى')); ?></th><th><?php echo e(__('انصراف من')); ?></th><th><?php echo e(__('انصراف إلى')); ?></th>
        </tr>
      </thead>
      <tbody>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <?php ($w = $row['weekday']); ?>
          <?php ($on = old('days.'.$w.'.is_working_day', $row['is_working_day'])); ?>
          <tr class="<?php echo e($on ? '' : 'is-off'); ?>">
            <td class="day-name"><?php echo e($dayNames[$w]); ?></td>
            <td><input type="checkbox" name="days[<?php echo e($w); ?>][is_working_day]" value="1" <?php if($on): echo 'checked'; endif; ?> style="accent-color:var(--brand-500);width:16px;height:16px"></td>
            <td><input class="input mono" type="time" name="days[<?php echo e($w); ?>][start_time]" value="<?php echo e(old('days.'.$w.'.start_time', $row['start_time'])); ?>"></td>
            <td><input class="input mono" type="time" name="days[<?php echo e($w); ?>][end_time]" value="<?php echo e(old('days.'.$w.'.end_time', $row['end_time'])); ?>"></td>
            <td><input class="input mono" type="number" min="0" max="180" name="days[<?php echo e($w); ?>][grace_minutes]" value="<?php echo e(old('days.'.$w.'.grace_minutes', $row['grace_minutes'])); ?>"></td>
            <td><input class="input mono" type="number" min="0" max="300" name="days[<?php echo e($w); ?>][break_minutes]" value="<?php echo e(old('days.'.$w.'.break_minutes', $row['break_minutes'])); ?>"></td>
            <td><input class="input mono" type="time" name="days[<?php echo e($w); ?>][punch_in_from]" value="<?php echo e(old('days.'.$w.'.punch_in_from', $row['punch_in_from'])); ?>"></td>
            <td><input class="input mono" type="time" name="days[<?php echo e($w); ?>][punch_in_to]" value="<?php echo e(old('days.'.$w.'.punch_in_to', $row['punch_in_to'])); ?>"></td>
            <td><input class="input mono" type="time" name="days[<?php echo e($w); ?>][punch_out_from]" value="<?php echo e(old('days.'.$w.'.punch_out_from', $row['punch_out_from'])); ?>"></td>
            <td><input class="input mono" type="time" name="days[<?php echo e($w); ?>][punch_out_to]" value="<?php echo e(old('days.'.$w.'.punch_out_to', $row['punch_out_to'])); ?>"></td>
          </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="row between mt-16">
    <button class="btn btn-primary" type="submit"><?php echo e($schedule ? __('حفظ التعديلات') : __('إنشاء الجدول')); ?></button>
    <a class="btn btn-ghost" href="<?php echo e($schedule ? route('admin.schedules.show', $schedule) : route('admin.schedules.index')); ?>"><?php echo e(__('إلغاء')); ?></a>
  </div>
</form>

<script>
  document.querySelectorAll('[data-day-preset]').forEach(function (button) {
    button.addEventListener('click', function () {
      var preset = button.dataset.dayPreset.split(',');
      document.querySelectorAll('input[name^="days["][name$="[is_working_day]"]').forEach(function (box) {
        var match = box.name.match(/days\[(\d)\]/);
        if (!match) return;
        box.checked = preset.indexOf(match[1]) !== -1;
        var row = box.closest('tr');
        if (row) row.classList.toggle('is-off', !box.checked);
      });
    });
  });
</script>
<?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/schedules/_form.blade.php ENDPATH**/ ?>