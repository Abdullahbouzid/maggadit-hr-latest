<?php $__env->startSection('title', __('نقل موظف')); ?>
<?php $__env->startSection('crumb', __('التنقلات / نقل جديد')); ?>
<?php $__env->startSection('page', 'transfers'); ?>
<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div><h1 class="page-title"><?php echo e(__('تسجيل نقل موظف بين المواقع')); ?></h1><p class="page-desc"><?php echo e(__('يُحدَّث الموقع الأساسي للموظف ويُحفظ سجل النقل مع الموقع السابق والجديد.')); ?></p></div>
    <div class="page-actions"><a class="btn btn-ghost" href="<?php echo e(route('admin.transfers.index')); ?>"><?php echo e(__('رجوع')); ?></a></div>
  </div>
  <div class="card" style="max-width:900px"><div class="card-body">
    <form method="POST" action="<?php echo e(route('admin.transfers.store')); ?>">
      <?php echo csrf_field(); ?>
      <div class="form-grid two">
        <div class="field">
          <label><?php echo e(__('الموظف')); ?></label>
          <select class="select" name="employee_id" required>
            <option value=""><?php echo e(__('اختر الموظف…')); ?></option>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $employee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <option value="<?php echo e($employee->id); ?>" <?php if((int) old('employee_id', $selectedEmployee) === $employee->id): echo 'selected'; endif; ?>>
                <?php echo e($employee->employee_number); ?> — <?php echo e($employee->full_name_ar); ?> (<?php echo e($employee->workLocation?->name_ar ?? __('بدون موقع')); ?>)
              </option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </select>
        </div>
        <div class="field">
          <label><?php echo e(__('إلى موقع')); ?></label>
          <select class="select" name="to_location_id" required>
            <option value=""><?php echo e(__('اختر الموقع الجديد…')); ?></option>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $locations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $location): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <option value="<?php echo e($location->id); ?>" <?php if(old('to_location_id') == $location->id): echo 'selected'; endif; ?>><?php echo e($location->name_ar); ?> — <?php echo e($location->city ?? ''); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </select>
        </div>
        <div class="field"><label><?php echo e(__('تاريخ النقل')); ?></label><input class="input mono" type="date" name="transferred_at" value="<?php echo e(old('transferred_at', now()->toDateString())); ?>" required></div>
        <div class="field"><label><?php echo e(__('السبب')); ?></label><input class="input" name="reason" value="<?php echo e(old('reason')); ?>" placeholder="<?php echo e(__('إعادة توزيع، حاجة تشغيلية…')); ?>"></div>
      </div>
      <div class="row mt-16">
        <button class="btn btn-primary" type="submit"><?php echo e(__('تسجيل النقل')); ?></button>
        <a class="btn btn-ghost" href="<?php echo e(route('admin.transfers.index')); ?>"><?php echo e(__('إلغاء')); ?></a>
      </div>
    </form>
  </div></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/transfers/create.blade.php ENDPATH**/ ?>