<?php ($leaveType = $leaveType ?? null); ?>
<form method="POST" action="<?php echo e($leaveType ? route('admin.leave-types.update', $leaveType) : route('admin.leave-types.store')); ?>">
  <?php echo csrf_field(); ?>
  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($leaveType): ?> <?php echo method_field('PUT'); ?> <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
  <div class="form-grid three">
    <div class="field"><label><?php echo e(__('الاسم بالعربية')); ?></label><input class="input" name="name_ar" value="<?php echo e(old('name_ar', $leaveType?->name_ar)); ?>" required></div>
    <div class="field"><label><?php echo e(__('الاسم بالإنجليزية')); ?></label><input class="input" name="name_en" value="<?php echo e(old('name_en', $leaveType?->name_en)); ?>"></div>
    <div class="field"><label><?php echo e(__('الرمز')); ?></label><input class="input mono" name="code" value="<?php echo e(old('code', $leaveType?->code)); ?>" required></div>
    <div class="field"><label><?php echo e(__('الرصيد السنوي (أيام)')); ?></label><input class="input mono" type="number" step="0.5" min="0" name="annual_days" value="<?php echo e(old('annual_days', $leaveType?->annual_days ?? 0)); ?>" required></div>
    <div class="field"><label><?php echo e(__('حد الترحيل (أيام)')); ?></label><input class="input mono" type="number" step="0.5" min="0" name="max_carry_over_days" value="<?php echo e(old('max_carry_over_days', $leaveType?->max_carry_over_days ?? 0)); ?>"></div>
    <div class="field"><label><?php echo e(__('ترتيب العرض')); ?></label><input class="input mono" type="number" min="0" name="sort_order" value="<?php echo e(old('sort_order', $leaveType?->sort_order ?? 0)); ?>"></div>
  </div>
  <div class="row wrap mt-8" style="gap:18px">
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = [
      'requires_approval' => __('تحتاج موافقة'),
      'deducts_balance' => __('تخصم من الرصيد'),
      'carry_over' => __('ترحيل الرصيد'),
      'counts_holidays' => __('تحتسب العطلات الرسمية'),
      'counts_weekends' => __('تحتسب أيام الراحة الأسبوعية'),
      'is_paid' => __('مدفوعة الأجر'),
      'is_active' => __('مفعّلة'),
    ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $flag => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <label class="small" style="display:flex;gap:6px;align-items:center">
        <input type="checkbox" name="<?php echo e($flag); ?>" value="1" <?php if(old($flag, $leaveType?->{$flag} ?? in_array($flag, ['requires_approval', 'deducts_balance', 'is_paid', 'is_active']))): echo 'checked'; endif; ?> style="accent-color:var(--brand-500);width:16px;height:16px">
        <?php echo e($label); ?>

      </label>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
  </div>
  <div class="row mt-16">
    <button class="btn btn-primary" type="submit"><?php echo e($leaveType ? __('حفظ التعديلات') : __('إضافة النوع')); ?></button>
    <a class="btn btn-ghost" href="<?php echo e($leaveType ? route('admin.leave-types.show', $leaveType) : route('admin.leave-types.index')); ?>"><?php echo e(__('إلغاء')); ?></a>
  </div>
</form>
<?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/leave-types/_form.blade.php ENDPATH**/ ?>