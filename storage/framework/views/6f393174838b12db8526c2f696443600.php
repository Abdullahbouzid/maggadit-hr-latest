<?php ($department = $department ?? null); ?>
<form method="POST" action="<?php echo e($department ? route('admin.departments.update', $department) : route('admin.departments.store')); ?>">
  <?php echo csrf_field(); ?>
  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($department): ?> <?php echo method_field('PUT'); ?> <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
  <div class="form-grid two">
    <div class="field"><label><?php echo e(__('اسم القسم (عربي)')); ?></label><input class="input" name="name_ar" value="<?php echo e(old('name_ar', $department?->name_ar)); ?>" required></div>
    <div class="field"><label><?php echo e(__('الاسم بالإنجليزية')); ?></label><input class="input" name="name_en" value="<?php echo e(old('name_en', $department?->name_en)); ?>"></div>
    <div class="field"><label><?php echo e(__('رمز القسم')); ?></label><input class="input mono" name="code" value="<?php echo e(old('code', $department?->code)); ?>" placeholder="HR" required></div>
    <div class="field">
      <label><?php echo e(__('القسم الأعلى')); ?></label>
      <select class="select" name="parent_id">
        <option value=""><?php echo e(__('بدون (قسم رئيسي)')); ?></option>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $departments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $option): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($option->id); ?>" <?php if((int) old('parent_id', $department?->parent_id) === $option->id): echo 'selected'; endif; ?>><?php echo e($option->name_ar); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </select>
    </div>
    <div class="field">
      <label><?php echo e(__('مدير القسم')); ?></label>
      <select class="select" name="manager_id">
        <option value=""><?php echo e(__('بدون')); ?></option>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $managers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $manager): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($manager->id); ?>" <?php if((int) old('manager_id', $department?->manager_id) === $manager->id): echo 'selected'; endif; ?>><?php echo e($manager->full_name_ar); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </select>
    </div>
    <div class="field">
      <label><?php echo e(__('الحالة')); ?></label>
      <label class="row" style="gap:8px;align-items:center;height:42px">
        <input type="checkbox" name="is_active" value="1" <?php if(old('is_active', $department?->is_active ?? true)): echo 'checked'; endif; ?>> <?php echo e(__('مفعّل')); ?>

      </label>
    </div>
  </div>
  <div class="row between mt-16">
    <button class="btn btn-primary" type="submit"><?php echo e($department ? __('حفظ التعديلات') : __('إضافة القسم')); ?></button>
    <a class="btn btn-ghost" href="<?php echo e($department ? route('admin.departments.show', $department) : route('admin.departments.index')); ?>"><?php echo e(__('إلغاء')); ?></a>
  </div>
</form>
<?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/departments/_form.blade.php ENDPATH**/ ?>