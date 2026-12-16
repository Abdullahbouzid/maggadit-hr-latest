<?php ($holiday = $holiday ?? null); ?>
<form method="POST" action="<?php echo e($holiday ? route('admin.holidays.update', $holiday) : route('admin.holidays.store')); ?>">
  <?php echo csrf_field(); ?>
  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($holiday): ?> <?php echo method_field('PUT'); ?> <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
  <div class="form-grid three">
    <div class="field"><label><?php echo e(__('الاسم بالعربية')); ?></label><input class="input" name="name_ar" value="<?php echo e(old('name_ar', $holiday?->name_ar)); ?>" required></div>
    <div class="field"><label><?php echo e(__('الاسم بالإنجليزية')); ?></label><input class="input" name="name_en" value="<?php echo e(old('name_en', $holiday?->name_en)); ?>"></div>
    <div class="field">
      <label><?php echo e(__('النوع')); ?></label>
      <select class="select" name="type" required>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = ['public' => __('رسمية'), 'religious' => __('دينية'), 'national' => __('وطنية'), 'company' => __('الشركة')]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($value); ?>" <?php if(old('type', $holiday?->type) === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </select>
    </div>
    <div class="field"><label><?php echo e(__('من تاريخ')); ?></label><input class="input mono" type="date" name="start_date" value="<?php echo e(old('start_date', $holiday?->start_date?->toDateString())); ?>" required></div>
    <div class="field"><label><?php echo e(__('إلى تاريخ')); ?></label><input class="input mono" type="date" name="end_date" value="<?php echo e(old('end_date', $holiday?->end_date?->toDateString())); ?>" required></div>
    <div class="field"><label><?php echo e(__('ملاحظات')); ?></label><input class="input" name="notes" value="<?php echo e(old('notes', $holiday?->notes)); ?>"></div>
  </div>
  <div class="field mt-8">
    <label><?php echo e(__('المواقع المستهدفة (تُهمَل عند اختيار «كل المواقع»)')); ?></label>
    <select class="select" name="locations[]" multiple size="4">
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $locations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $location): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <option value="<?php echo e($location->id); ?>" <?php if(in_array($location->id, old('locations', $holiday?->workLocations->pluck('id')->all() ?? []))): echo 'selected'; endif; ?>><?php echo e($location->name_ar); ?></option>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </select>
  </div>
  <div class="row wrap mt-8" style="gap:18px">
    <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="applies_to_all_locations" value="1" <?php if(old('applies_to_all_locations', $holiday?->applies_to_all_locations ?? true)): echo 'checked'; endif; ?> style="accent-color:var(--brand-500);width:16px;height:16px"> <?php echo e(__('تشمل جميع المواقع')); ?></label>
    <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="repeats_annually" value="1" <?php if(old('repeats_annually', $holiday?->repeats_annually)): echo 'checked'; endif; ?> style="accent-color:var(--brand-500);width:16px;height:16px"> <?php echo e(__('تتكرر سنوياً')); ?></label>
    <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="is_active" value="1" <?php if(old('is_active', $holiday?->is_active ?? true)): echo 'checked'; endif; ?> style="accent-color:var(--brand-500);width:16px;height:16px"> <?php echo e(__('مفعّلة')); ?></label>
  </div>
  <div class="row mt-16">
    <button class="btn btn-primary" type="submit"><?php echo e($holiday ? __('حفظ التعديلات') : __('إضافة العطلة')); ?></button>
    <a class="btn btn-ghost" href="<?php echo e($holiday ? route('admin.holidays.show', $holiday) : route('admin.holidays.index')); ?>"><?php echo e(__('إلغاء')); ?></a>
  </div>
</form>
<?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/holidays/_form.blade.php ENDPATH**/ ?>