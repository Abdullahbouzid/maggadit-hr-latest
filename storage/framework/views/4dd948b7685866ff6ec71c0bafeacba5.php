<?php ($position = $position ?? null); ?>
<form method="POST" action="<?php echo e($position ? route('admin.job-positions.update', $position) : route('admin.job-positions.store')); ?>">
  <?php echo csrf_field(); ?>
  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($position): ?> <?php echo method_field('PUT'); ?> <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
  <div class="form-grid two">
    <div class="field"><label><?php echo e(__('المسمى (عربي)')); ?></label><input class="input" name="title_ar" value="<?php echo e(old('title_ar', $position?->title_ar)); ?>" required></div>
    <div class="field"><label><?php echo e(__('المسمى بالإنجليزية')); ?></label><input class="input" name="title_en" value="<?php echo e(old('title_en', $position?->title_en)); ?>"></div>
    <div class="field"><label><?php echo e(__('الرمز')); ?></label><input class="input mono" name="code" value="<?php echo e(old('code', $position?->code)); ?>" placeholder="PRD-SUP" required></div>
    <div class="field">
      <label><?php echo e(__('القسم')); ?></label>
      <select class="select" name="department_id" required>
        <option value=""><?php echo e(__('اختر القسم')); ?></option>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $departments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $option): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($option->id); ?>" <?php if((int) old('department_id', $position?->department_id ?? request('department')) === $option->id): echo 'selected'; endif; ?>><?php echo e($option->name_ar); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </select>
    </div>
    <div class="field">
      <label><?php echo e(__('الحالة')); ?></label>
      <label class="row" style="gap:8px;align-items:center;height:42px">
        <input type="checkbox" name="is_active" value="1" <?php if(old('is_active', $position?->is_active ?? true)): echo 'checked'; endif; ?>> <?php echo e(__('مفعّل')); ?>

      </label>
    </div>
  </div>
  <div class="row between mt-16">
    <button class="btn btn-primary" type="submit"><?php echo e($position ? __('حفظ التعديلات') : __('إضافة المسمى')); ?></button>
    <a class="btn btn-ghost" href="<?php echo e($position ? route('admin.job-positions.show', $position) : route('admin.job-positions.index')); ?>"><?php echo e(__('إلغاء')); ?></a>
  </div>
</form>
<?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/job-positions/_form.blade.php ENDPATH**/ ?>