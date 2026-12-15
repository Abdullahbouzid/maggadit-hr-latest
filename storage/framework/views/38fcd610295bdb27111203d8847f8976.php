<?php $__env->startSection('title', __('الموظفون')); ?>
<?php $__env->startSection('crumb', __('الموظفون')); ?>
<?php $__env->startSection('page', 'employees'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('الموظفون')); ?></h1>
      <p class="page-desc"><?php echo e($employees->total()); ?> <?php echo e(__('موظف · بيانات الموظفين ومواقع العمل والمديرين المباشرين')); ?></p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="<?php echo e(route('admin.reports.export')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-download"></use></svg> <?php echo e(__('تصدير القائمة')); ?>

      </a>
      <a class="btn btn-primary" href="<?php echo e(route('admin.employees.create')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-plus"></use></svg> <?php echo e(__('إضافة موظف')); ?>

      </a>
    </div>
  </div>

  <div class="grid g4 mb-16">
    <div class="stat" style="padding:15px">
      <div class="stat-top">
        <div class="stat-icon"><svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-users"></use></svg></div>
        <div><div class="stat-label"><?php echo e(__('إجمالي الموظفين')); ?></div><div class="stat-value" style="font-size:22px"><?php echo e($counts['total']); ?></div></div>
      </div>
    </div>
    <div class="stat" style="padding:15px">
      <div class="stat-top">
        <div class="stat-icon green"><svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-user-check"></use></svg></div>
        <div><div class="stat-label"><?php echo e(__('نشط')); ?></div><div class="stat-value" style="font-size:22px"><?php echo e($counts['active']); ?></div></div>
      </div>
    </div>
    <div class="stat" style="padding:15px">
      <div class="stat-top">
        <div class="stat-icon amber"><svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-alert"></use></svg></div>
        <div><div class="stat-label"><?php echo e(__('موقوف')); ?></div><div class="stat-value" style="font-size:22px"><?php echo e($counts['suspended']); ?></div></div>
      </div>
    </div>
    <div class="stat" style="padding:15px">
      <div class="stat-top">
        <div class="stat-icon red"><svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-x-circle"></use></svg></div>
        <div><div class="stat-label"><?php echo e(__('منتهي الخدمة')); ?></div><div class="stat-value" style="font-size:22px"><?php echo e($counts['terminated']); ?></div></div>
      </div>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-body" style="padding:16px 20px">
      <form method="GET" class="row wrap" style="gap:10px;align-items:flex-end">
        <div class="field" style="flex:1;min-width:200px">
          <label><?php echo e(__('بحث')); ?></label>
          <div class="input-group">
            <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-search"></use></svg>
            <input class="input" name="q" placeholder="<?php echo e(__('الاسم، الرقم الوظيفي أو الهاتف…')); ?>" value="<?php echo e(request('q')); ?>">
          </div>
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
        <div class="field" style="width:180px">
          <label><?php echo e(__('الموقع')); ?></label>
          <select class="select" name="location">
            <option value=""><?php echo e(__('كل المواقع')); ?></option>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $locations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $location): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <option value="<?php echo e($location->id); ?>" <?php if(request('location') == $location->id): echo 'selected'; endif; ?>><?php echo e($location->name_ar); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </select>
        </div>
        <div class="field" style="width:150px">
          <label><?php echo e(__('الحالة')); ?></label>
          <select class="select" name="status">
            <option value=""><?php echo e(__('الكل')); ?></option>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <option value="<?php echo e($status->value); ?>" <?php if(request('status') === $status->value): echo 'selected'; endif; ?>><?php echo e($status->getLabel()); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </select>
        </div>
        <button class="btn btn-primary" type="submit"><?php echo e(__('تصفية')); ?></button>
        <a class="btn btn-ghost" href="<?php echo e(route('admin.employees.index')); ?>"><?php echo e(__('مسح')); ?></a>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr><th><?php echo e(__('الموظف')); ?></th><th><?php echo e(__('القسم')); ?></th><th><?php echo e(__('المسمى الوظيفي')); ?></th><th><?php echo e(__('الموقع')); ?></th><th><?php echo e(__('الدوام')); ?></th><th><?php echo e(__('الهاتف')); ?></th><th><?php echo e(__('الحالة')); ?></th><th><?php echo e(__('إجراءات')); ?></th></tr>
        </thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $employee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td>
                <div class="person">
                  <span class="avatar"><?php echo e(mb_substr($employee->full_name_ar, 0, 1)); ?></span>
                  <div>
                    <div class="p-name"><a href="<?php echo e(route('admin.employees.show', $employee)); ?>"><?php echo e($employee->full_name_ar); ?></a></div>
                    <div class="p-meta mono"><?php echo e($employee->employee_number); ?></div>
                  </div>
                </div>
              </td>
              <td class="small"><?php echo e($employee->department?->name_ar ?? '—'); ?></td>
              <td class="small"><?php echo e($employee->jobPosition?->title_ar ?? '—'); ?></td>
              <td class="small"><?php echo e($employee->workLocation?->name_ar ?? '—'); ?></td>
              <td class="num small"><?php echo e($employee->start_time); ?> — <?php echo e($employee->end_time); ?></td>
              <td class="num small"><?php echo e($employee->phone ?? '—'); ?></td>
              <td>
                <span class="badge <?php echo e(['active' => 'b-success', 'suspended' => 'b-warning', 'resigned' => 'b-neutral', 'terminated' => 'b-danger'][$employee->status->value] ?? 'b-neutral'); ?>">
                  <?php echo e($employee->status->getLabel()); ?>

                </span>
              </td>
              <td>
                <div class="table-actions">
                  <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.employees.show', $employee)); ?>"><?php echo e(__('عرض')); ?></a>
                  <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.employees.edit', $employee)); ?>"><?php echo e(__('تعديل')); ?></a>
                  <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('employees.delete')): ?>
                    <?php echo $__env->make('admin.partials.delete-form', [
                      'action' => route('admin.employees.destroy', $employee),
                      'confirm' => __('حذف الموظف').' '.$employee->full_name_ar.'؟',
                    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="8" class="muted" style="text-align:center;padding:30px"><?php echo e(__('لا يوجد موظفون مطابقون.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php echo $__env->make('admin.partials.pagination', ['paginator' => $employees], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/employees/index.blade.php ENDPATH**/ ?>