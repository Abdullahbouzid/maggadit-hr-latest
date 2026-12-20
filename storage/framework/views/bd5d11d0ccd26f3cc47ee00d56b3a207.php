<?php $__env->startSection('title', __('مواقع العمل المسندة')); ?>
<?php $__env->startSection('crumb', __('التنقلات / مواقع متعددة')); ?>
<?php $__env->startSection('page', 'transfers'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('إسناد مواقع عمل متعددة للموظف')); ?></h1>
      <p class="page-desc"><?php echo e(__('يمكن للموظف البصم من أي موقع مسند له ما دام داخل نطاقه الجغرافي، ويتحقق الخادم من المسافة في كل عملية.')); ?></p>
    </div>
    <div class="page-actions">
      <a class="btn btn-ghost" href="<?php echo e(route('admin.transfers.index')); ?>"><?php echo e(__('رجوع للتنقلات')); ?></a>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-body">
      <form method="GET" class="row wrap" style="gap:10px;align-items:flex-end">
        <div class="field" style="min-width:320px">
          <label><?php echo e(__('اختر الموظف')); ?></label>
          <select class="select" name="employee" onchange="this.form.submit()">
            <option value=""><?php echo e(__('— اختر موظفاً —')); ?></option>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $employee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <option value="<?php echo e($employee->id); ?>" <?php if($selected?->id === $employee->id): echo 'selected'; endif; ?>>
                <?php echo e($employee->employee_number); ?> — <?php echo e($employee->full_name_ar); ?> (<?php echo e($allowedCounts[$employee->id] ?? 0); ?> <?php echo e(__('موقع')); ?>)
              </option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </select>
        </div>
        <noscript><button class="btn btn-primary" type="submit"><?php echo e(__('عرض')); ?></button></noscript>
      </form>
    </div>
  </div>

  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($selected): ?>
    <div class="card mb-16">
      <div class="card-head">
        <div>
          <div class="card-title"><?php echo e($selected->full_name_ar); ?></div>
          <div class="card-sub">
            <?php echo e($selected->employee_number); ?> · <?php echo e($selected->department?->name_ar ?? __('بدون قسم')); ?> ·
            <?php echo e(__('الموقع الأساسي')); ?>: <?php echo e($selected->workLocation?->name_ar ?? __('غير محدد')); ?>

          </div>
        </div>
        <div class="right">
          <span class="badge b-neutral no-dot"><?php echo e($allowedCounts[$selected->id] ?? 0); ?> <?php echo e(__('موقع مسند')); ?></span>
        </div>
      </div>
      <div class="card-body">
        <form method="POST" action="<?php echo e(route('admin.transfers.locations.sync', $selected)); ?>">
          <?php echo csrf_field(); ?>
          <div class="table-wrap">
            <table class="tbl">
              <thead>
                <tr>
                  <th style="width:56px"><?php echo e(__('إسناد')); ?></th>
                  <th><?php echo e(__('الموقع')); ?></th>
                  <th><?php echo e(__('النطاق')); ?></th>
                  <th><?php echo e(__('الموظفون')); ?></th>
                  <th style="width:130px"><?php echo e(__('أساسي')); ?></th>
                </tr>
              </thead>
              <tbody>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $locations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $location): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <?php ($assigned = $selected->locations->firstWhere('id', $location->id)); ?>
                  <tr>
                    <td>
                      <input type="checkbox" name="locations[]" value="<?php echo e($location->id); ?>"
                             <?php if(old('locations') ? in_array($location->id, old('locations')) : $assigned !== null): echo 'checked'; endif; ?>
                             style="accent-color:var(--brand-500);width:17px;height:17px">
                    </td>
                    <td>
                      <b><?php echo e($location->name_ar); ?></b>
                      <div class="sub mono"><?php echo e($location->code); ?> · <?php echo e($location->city ?? '—'); ?></div>
                    </td>
                    <td class="num small"><?php echo e($location->geofence_radius_m); ?> <?php echo e(__('م')); ?></td>
                    <td class="num small"><?php echo e($location->employees_count ?? $location->employees()->count()); ?></td>
                    <td>
                      <input type="radio" name="primary" value="<?php echo e($location->id); ?>"
                             <?php if((int) old('primary', $selected->work_location_id) === $location->id): echo 'checked'; endif; ?>
                             style="accent-color:var(--brand-500);width:16px;height:16px">
                    </td>
                  </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
              </tbody>
            </table>
          </div>

          <div class="form-grid two mt-16">
            <div class="field"><label><?php echo e(__('صالح من (اختياري)')); ?></label><input class="input mono" type="date" name="valid_from" value="<?php echo e(old('valid_from', $assigned?->pivot?->valid_from)); ?>"></div>
            <div class="field"><label><?php echo e(__('صالح حتى (اختياري)')); ?></label><input class="input mono" type="date" name="valid_to" value="<?php echo e(old('valid_to', $assigned?->pivot?->valid_to)); ?>"></div>
          </div>

          <div class="row mt-16">
            <button class="btn btn-primary" type="submit"><?php echo e(__('حفظ مواقع العمل')); ?></button>
            <a class="btn btn-ghost" href="<?php echo e(route('admin.transfers.locations', ['employee' => $selected->id])); ?>"><?php echo e(__('إلغاء')); ?></a>
          </div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <div class="card-title"><?php echo e(__('المواقع المسندة حالياً')); ?></div>
        <div class="card-sub"><?php echo e(__('يُستخدم الموقع الأساسي في التقارير، ويمكن البصم من أي موقع مسند.')); ?></div>
      </div>
      <div class="card-body" style="display:flex;gap:10px;flex-wrap:wrap">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $selected->locations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $location): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
          <span class="badge <?php echo e($location->pivot->is_primary ? 'b-success' : 'b-neutral'); ?>">
            <?php echo e($location->name_ar); ?> · <?php echo e($location->geofence_radius_m); ?><?php echo e(__('م')); ?>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($location->pivot->is_primary): ?> · <?php echo e(__('أساسي')); ?> <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($location->pivot->valid_to): ?> · <?php echo e(__('حتى')); ?> <?php echo e($location->pivot->valid_to); ?> <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </span>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
          <span class="muted"><?php echo e(__('لا توجد مواقع مسندة — سيُستخدم الموقع الأساسي فقط.')); ?></span>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </div>
    </div>
  <?php else: ?>
    <div class="card">
      <div class="card-body">
        <div class="table-wrap">
          <table class="tbl">
            <thead>
              <tr><th><?php echo e(__('الموظف')); ?></th><th><?php echo e(__('الموقع الأساسي')); ?></th><th><?php echo e(__('مواقع مسندة')); ?></th><th></th></tr>
            </thead>
            <tbody>
              <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $employee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                  <td>
                    <div class="person">
                      <span class="avatar"><?php echo e(mb_substr($employee->full_name_ar, 0, 1)); ?></span>
                      <div>
                        <div class="p-name"><?php echo e($employee->full_name_ar); ?></div>
                        <div class="p-meta mono"><?php echo e($employee->employee_number); ?></div>
                      </div>
                    </div>
                  </td>
                  <td class="small"><?php echo e($employee->workLocation?->name_ar ?? '—'); ?></td>
                  <td class="num"><?php echo e($allowedCounts[$employee->id] ?? 0); ?></td>
                  <td class="num">
                    <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.transfers.locations', ['employee' => $employee->id])); ?>"><?php echo e(__('إدارة المواقع')); ?></a>
                  </td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/transfers/locations.blade.php ENDPATH**/ ?>