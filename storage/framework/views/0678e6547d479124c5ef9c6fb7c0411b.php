<?php $__env->startSection('title', __('موقع عمل')); ?>
<?php $__env->startSection('crumb', __('مواقع العمل / عرض')); ?>
<?php $__env->startSection('page', 'locations'); ?>
<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e($location->name_ar); ?></h1>
      <p class="page-desc mono"><?php echo e($location->code); ?> · <?php echo e($location->city ?? __('بدون مدينة')); ?> <?php echo e(__('· نطاق')); ?> <?php echo e($location->geofence_radius_m); ?> <?php echo e(__('م')); ?></p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="<?php echo e(route('admin.employees.index', ['location' => $location->id])); ?>"><?php echo e(__('موظفو الموقع')); ?></a>
      <a class="btn btn-primary" href="<?php echo e(route('admin.locations.edit', $location)); ?>"><?php echo e(__('تعديل')); ?></a>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('work-locations.delete')): ?>
        <?php echo $__env->make('admin.partials.delete-form', [
          'action' => route('admin.locations.destroy', $location),
          'confirm' => __('حذف موقع العمل').' '.$location->name_ar.'؟',
          'buttonClass' => 'btn btn-outline is-danger',
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
      <?php endif; ?>
      <a class="btn btn-ghost" href="<?php echo e(route('admin.locations.index')); ?>"><?php echo e(__('رجوع')); ?></a>
    </div>
  </div>

  <div class="grid g4 mb-16">
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('الموظفون')); ?></div><div class="stat-value" style="font-size:22px"><?php echo e($location->employees_count); ?></div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('نطاق السماح')); ?></div><div class="stat-value" style="font-size:22px"><?php echo e($location->geofence_radius_m); ?> <small><?php echo e(__('م')); ?></small></div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('الإحداثيات')); ?></div><div class="stat-value mono" style="font-size:13px;margin-top:6px"><?php echo e(number_format((float) $location->latitude, 5)); ?>, <?php echo e(number_format((float) $location->longitude, 5)); ?></div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('الحالة')); ?></div><div class="stat-value" style="font-size:15px;margin-top:6px"><?php echo e($location->is_active ? __('مفعّل') : __('موقوف')); ?></div></div></div></div>
  </div>

  <?php echo $__env->make('admin.partials.locations-map-live', ['locations' => $mapLocations, 'mapHeight' => 320, 'totalEmployees' => $location->employees_count], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

  <div class="card mt-16">
    <div class="card-head"><div class="card-title"><?php echo e(__('موظفو الموقع')); ?></div>
      <div class="right"><span class="badge b-neutral no-dot"><?php echo e($employees->count()); ?> <?php echo e(__('موظف')); ?></span></div>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th><?php echo e(__('الموظف')); ?></th><th><?php echo e(__('القسم')); ?></th><th><?php echo e(__('المسمى')); ?></th><th><?php echo e(__('الحالة')); ?></th><th></th></tr></thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $employee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td><div class="person"><span class="avatar"><?php echo e(mb_substr($employee->full_name_ar, 0, 1)); ?></span><div><div class="p-name"><?php echo e($employee->full_name_ar); ?></div><div class="p-meta mono"><?php echo e($employee->employee_number); ?></div></div></div></td>
              <td class="small"><?php echo e($employee->department?->name_ar ?? '—'); ?></td>
              <td class="small"><?php echo e($employee->jobPosition?->title_ar ?? '—'); ?></td>
              <td class="small"><?php echo e($employee->status->getLabel()); ?></td>
              <td><a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.employees.show', $employee)); ?>"><?php echo e(__('عرض')); ?></a></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="5" class="muted" style="text-align:center;padding:24px"><?php echo e(__('لا يوجد موظفون بهذا الموقع.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/locations/show.blade.php ENDPATH**/ ?>