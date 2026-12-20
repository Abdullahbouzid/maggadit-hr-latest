<?php ($location = $location ?? null); ?>
<form method="POST" action="<?php echo e($location ? route('admin.locations.update', $location) : route('admin.locations.store')); ?>">
  <?php echo csrf_field(); ?>
  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($location): ?> <?php echo method_field('PUT'); ?> <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
  <div class="form-grid three">
    <div class="field"><label><?php echo e(__('الاسم بالعربية')); ?></label><input class="input" name="name_ar" value="<?php echo e(old('name_ar', $location?->name_ar)); ?>" required></div>
    <div class="field"><label><?php echo e(__('الاسم بالإنجليزية')); ?></label><input class="input" name="name_en" value="<?php echo e(old('name_en', $location?->name_en)); ?>"></div>
    <div class="field"><label><?php echo e(__('رمز الموقع')); ?></label><input class="input mono" name="code" value="<?php echo e(old('code', $location?->code)); ?>" required></div>
    <div class="field"><label><?php echo e(__('المدينة')); ?></label><input class="input" name="city" value="<?php echo e(old('city', $location?->city)); ?>"></div>
    <div class="field"><label><?php echo e(__('العنوان')); ?></label><input class="input" name="address" value="<?php echo e(old('address', $location?->address)); ?>"></div>
    <div class="field">
      <label><?php echo e(__('مدير الموقع')); ?></label>
      <select class="select" name="manager_id">
        <option value=""><?php echo e(__('بدون')); ?></option>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $managers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $manager): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($manager->id); ?>" <?php if(old('manager_id', $location?->manager_id) == $manager->id): echo 'selected'; endif; ?>><?php echo e($manager->full_name_ar); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </select>
    </div>
    <div class="field"><label><?php echo e(__('خط العرض')); ?></label><input class="input mono" type="number" step="0.0000001" name="latitude" value="<?php echo e(old('latitude', $location?->latitude)); ?>" required></div>
    <div class="field"><label><?php echo e(__('خط الطول')); ?></label><input class="input mono" type="number" step="0.0000001" name="longitude" value="<?php echo e(old('longitude', $location?->longitude)); ?>" required></div>
    <div class="field"><label><?php echo e(__('نطاق السماح (متر)')); ?></label><input class="input mono" type="number" min="10" max="5000" name="geofence_radius_m" value="<?php echo e(old('geofence_radius_m', $location?->geofence_radius_m ?? 100)); ?>" required></div>
  </div>
  <div class="field mt-8"><label><?php echo e(__('ملاحظات')); ?></label><input class="input" name="notes" value="<?php echo e(old('notes', $location?->notes)); ?>"></div>
  <div class="row wrap mt-8" style="gap:18px">
    <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="is_active" value="1" <?php if(old('is_active', $location?->is_active ?? true)): echo 'checked'; endif; ?> style="accent-color:var(--brand-500);width:16px;height:16px"> <?php echo e(__('مفعّل')); ?></label>
  </div>
  <?php echo $__env->make('admin.partials.location-picker', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  <div class="row mt-16">
    <button class="btn btn-primary" type="submit"><?php echo e($location ? __('حفظ التعديلات') : __('إضافة الموقع')); ?></button>
    <a class="btn btn-ghost" href="<?php echo e($location ? route('admin.locations.show', $location) : route('admin.locations.index')); ?>"><?php echo e(__('إلغاء')); ?></a>
  </div>
</form>
<?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/locations/_form.blade.php ENDPATH**/ ?>