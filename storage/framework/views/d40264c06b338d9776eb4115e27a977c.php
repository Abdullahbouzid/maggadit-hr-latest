<?php $__env->startSection('title', __('مواقع العمل')); ?>
<?php $__env->startSection('crumb', __('مواقع العمل')); ?>
<?php $__env->startSection('page', 'locations'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('مواقع العمل والفروع')); ?></h1>
      <p class="page-desc"><?php echo e($locations->count()); ?> <?php echo e(__('مواقع · النطاق الجغرافي يُطبَّق على الخادم عند تسجيل الحضور')); ?></p>
    </div>
    <div class="page-actions">
      <a class="btn btn-primary" href="<?php echo e(route('admin.locations.create')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-plus"></use></svg> <?php echo e(__('موقع جديد')); ?>

      </a>
    </div>
  </div>

  <?php echo $__env->make('admin.partials.locations-map-live', ['locations' => $locations, 'mapHeight' => 380, 'showManageLink' => false], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

  <div class="card mb-16">
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr><th><?php echo e(__('الموقع')); ?></th><th><?php echo e(__('المدينة')); ?></th><th><?php echo e(__('العنوان')); ?></th><th><?php echo e(__('الإحداثيات')); ?></th><th><?php echo e(__('النطاق')); ?></th><th><?php echo e(__('المدير')); ?></th><th><?php echo e(__('الموظفون')); ?></th><th><?php echo e(__('الحالة')); ?></th><th><?php echo e(__('إجراءات')); ?></th></tr>
        </thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $locations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $location): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td><b><a href="<?php echo e(route('admin.locations.show', $location)); ?>"><?php echo e($location->name_ar); ?></a></b><div class="sub mono"><?php echo e($location->code); ?></div></td>
              <td class="small"><?php echo e($location->city ?? '—'); ?></td>
              <td class="small"><?php echo e($location->address ?? '—'); ?></td>
              <td class="small mono"><?php echo e(number_format((float) $location->latitude, 5)); ?>, <?php echo e(number_format((float) $location->longitude, 5)); ?></td>
              <td class="num">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($location->hasPolygon()): ?>
                  <span class="badge b-info no-dot"><?php echo e(__('مضلع')); ?></span>
                  <div class="sub mono"><?php echo e(number_format($location->geofenceAreaSqm())); ?> <?php echo e(__('م²')); ?></div>
                <?php else: ?>
                  <?php echo e($location->geofence_radius_m); ?> <?php echo e(__('م')); ?>

                  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($location->accuracySlackMeters() > 0): ?>
                    <div class="sub mono">+<?php echo e((int) round($location->accuracySlackMeters())); ?> <?php echo e(__('م هامش دقة')); ?></div>
                  <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
              </td>
              <td class="small"><?php echo e($location->manager?->full_name_ar ?? '—'); ?></td>
              <td class="num"><?php echo e($location->employees_count); ?></td>
              <td><span class="badge <?php echo e($location->is_active ? 'b-success' : 'b-neutral'); ?>"><?php echo e($location->is_active ? __('مفعّل') : __('موقوف')); ?></span></td>
              <td><div class="table-actions">
                <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.locations.show', $location)); ?>"><?php echo e(__('عرض')); ?></a>
                <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.locations.edit', $location)); ?>"><?php echo e(__('تعديل')); ?></a>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('work-locations.delete')): ?>
                  <?php echo $__env->make('admin.partials.delete-form', [
                    'action' => route('admin.locations.destroy', $location),
                    'confirm' => __('حذف موقع العمل').' '.$location->name_ar.'؟',
                  ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php endif; ?>
              </div></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="9" class="muted" style="text-align:center;padding:30px"><?php echo e(__('لا توجد مواقع عمل.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/bouzid/Downloads/maggadit-hr-latest/resources/views/admin/locations/index.blade.php ENDPATH**/ ?>