<?php $__env->startSection('title', __('مركز التقارير')); ?>
<?php $__env->startSection('crumb', __('مركز التقارير')); ?>
<?php $__env->startSection('page', 'reports'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('مركز التقارير')); ?></h1>
      <p class="page-desc"><?php echo e($from); ?> — <?php echo e($to); ?> · <?php echo e($summary['records']); ?> <?php echo e(__('سجل حضور')); ?></p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="<?php echo e(route('admin.reports.export', request()->only('from', 'to', 'location', 'department'))); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-download"></use></svg> <?php echo e(__('تصدير CSV')); ?>

      </a>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-body" style="padding:16px 20px">
      <form method="GET" class="row wrap" style="gap:10px;align-items:flex-end">
        <div class="field" style="width:160px"><label><?php echo e(__('من تاريخ')); ?></label><input class="input mono" type="date" name="from" value="<?php echo e($from); ?>"></div>
        <div class="field" style="width:160px"><label><?php echo e(__('إلى تاريخ')); ?></label><input class="input mono" type="date" name="to" value="<?php echo e($to); ?>"></div>
        <div class="field" style="width:180px">
          <label><?php echo e(__('الموقع')); ?></label>
          <select class="select" name="location">
            <option value=""><?php echo e(__('كل المواقع')); ?></option>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $locations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $location): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <option value="<?php echo e($location->id); ?>" <?php if(request('location') == $location->id): echo 'selected'; endif; ?>><?php echo e($location->name_ar); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </select>
        </div>
        <div class="field" style="width:180px">
          <label><?php echo e(__('القسم')); ?></label>
          <select class="select" name="department">
            <option value=""><?php echo e(__('كل الأقسام')); ?></option>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $departments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $department): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <option value="<?php echo e($department->id); ?>" <?php if(request('department') == $department->id): echo 'selected'; endif; ?>><?php echo e($department->name_ar); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </select>
        </div>
        <button class="btn btn-primary" type="submit"><?php echo e(__('تحديث التقرير')); ?></button>
      </form>
    </div>
  </div>

  <div class="grid g5 mb-16">
    <div class="stat"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('الموظفون')); ?></div><div class="stat-value"><?php echo e($summary['employees']); ?></div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('السجلات')); ?></div><div class="stat-value"><?php echo e($summary['records']); ?></div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('ساعات العمل')); ?></div><div class="stat-value"><?php echo e($summary['worked']); ?></div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('دقائق التأخير')); ?></div><div class="stat-value"><?php echo e($summary['late']); ?></div></div></div></div>
    <div class="stat"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('دقائق إضافي')); ?></div><div class="stat-value"><?php echo e($summary['overtime']); ?></div></div></div></div>
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <div class="card-title"><?php echo e(__('ملخص الحضور حسب الموظف')); ?></div>
        <div class="card-sub"><?php echo e(__('مرتب حسب ساعات العمل الفعلية')); ?></div>
      </div>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th><?php echo e(__('الموظف')); ?></th><th><?php echo e(__('القسم')); ?></th><th><?php echo e(__('أيام مسجّلة')); ?></th><th><?php echo e(__('ساعات العمل')); ?></th><th><?php echo e(__('تأخير (د)')); ?></th><th><?php echo e(__('إضافي (د)')); ?></th><th><?php echo e(__('غياب')); ?></th></tr></thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $byEmployee; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td>
                <div class="person">
                  <span class="avatar"><?php echo e(mb_substr($row['employee']?->full_name_ar ?? __('م'), 0, 1)); ?></span>
                  <div>
                    <div class="p-name"><?php echo e($row['employee']?->full_name_ar); ?></div>
                    <div class="p-meta mono"><?php echo e($row['employee']?->employee_number); ?></div>
                  </div>
                </div>
              </td>
              <td class="small"><?php echo e($row['employee']?->department?->name_ar ?? '—'); ?></td>
              <td class="num"><?php echo e($row['days']); ?></td>
              <td class="num"><b><?php echo e($row['worked']); ?></b></td>
              <td class="num"><?php echo e($row['late']); ?></td>
              <td class="num"><?php echo e($row['overtime']); ?></td>
              <td class="num"><?php echo e($row['absent']); ?></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="7" class="muted" style="text-align:center;padding:30px"><?php echo e(__('لا توجد بيانات في هذه الفترة.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/reports/index.blade.php ENDPATH**/ ?>