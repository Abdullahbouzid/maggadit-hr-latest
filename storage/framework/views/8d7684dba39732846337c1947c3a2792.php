<?php $__env->startSection('title', __('الإعلانات')); ?>
<?php $__env->startSection('crumb', __('الإعلانات')); ?>
<?php $__env->startSection('page', 'announcements'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('إعلانات الإجازات')); ?></h1>
      <p class="page-desc"><?php echo e(__('أعلن إجازة لكل الموظفين أو لقسم أو لموظفين محددين، وسجّل اليوم كإجازة في سجل الحضور تلقائياً.')); ?></p>
    </div>
    <div class="page-actions">
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('announcements.create')): ?>
        <a class="btn btn-primary" href="<?php echo e(route('admin.announcements.create')); ?>">
          <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-plus"></use></svg> <?php echo e(__('إعلان جديد')); ?>

        </a>
      <?php endif; ?>
    </div>
  </div>

  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($active->isNotEmpty()): ?>
    <div class="card mb-16">
      <div class="card-head">
        <div class="card-title"><?php echo e(__('إعلانات سارية')); ?></div>
        <div class="small muted"><?php echo e(__('مرئية لجميع المستخدمين')); ?></div>
      </div>
      <div class="card-body" style="display:grid;gap:10px">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $active; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <a class="announce-card" href="<?php echo e(route('admin.announcements.show', $item)); ?>">
            <div class="stat-icon <?php echo e($item->as_holiday ? 'amber' : 'green'); ?>" style="width:38px;height:38px">
              <svg class="i i-sm"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-calendar"></use></svg>
            </div>
            <div style="flex:1;min-width:0">
              <div class="p-name"><?php echo e($item->title); ?></div>
              <div class="small muted">
                <?php echo e($item->start_date->format('Y-m-d')); ?> → <?php echo e($item->end_date->format('Y-m-d')); ?>

                · <?php echo e($item->daysCount()); ?> <?php echo e(__('يوم')); ?>

                · <?php echo e($item->targetLabel()); ?>

                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($item->leaveType): ?> · <?php echo e($item->leaveType->name_ar); ?> <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
              </div>
            </div>
            <span class="badge <?php echo e($item->applied_at ? 'b-success' : 'b-neutral'); ?>">
              <?php echo e($item->applied_at ? __('مطبَّق') : __('غير مطبَّق')); ?>

            </span>
          </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </div>
    </div>
  <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

  <div class="card">
    <div class="card-head">
      <form class="row wrap" method="GET" action="<?php echo e(route('admin.announcements.index')); ?>" style="gap:8px;flex:1">
        <input class="input" name="q" value="<?php echo e(request('q')); ?>" placeholder="<?php echo e(__('بحث بعنوان الإعلان…')); ?>" style="max-width:260px">
        <select class="select" name="target" style="max-width:200px">
          <option value=""><?php echo e(__('كل الفئات')); ?></option>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = ['all' => __('جميع الموظفين'), 'departments' => __('أقسام محددة'), 'employees' => __('موظفون محددون')]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $optionLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($value); ?>" <?php if(request('target') === $value): echo 'selected'; endif; ?>><?php echo e($optionLabel); ?></option>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </select>
        <button class="btn btn-outline btn-sm" type="submit"><?php echo e(__('تصفية')); ?></button>
      </form>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th><?php echo e(__('الإعلان')); ?></th>
            <th><?php echo e(__('من')); ?></th>
            <th><?php echo e(__('إلى')); ?></th>
            <th><?php echo e(__('الفئة')); ?></th>
            <th><?php echo e(__('نوع الإجازة')); ?></th>
            <th><?php echo e(__('سجلات')); ?></th>
            <th><?php echo e(__('الحالة')); ?></th>
            <th><?php echo e(__('إجراءات')); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $announcements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td>
                <b><?php echo e($item->title); ?></b>
                <div class="sub"><?php echo e($item->body ?: $item->title_en); ?></div>
              </td>
              <td class="num"><?php echo e($item->start_date->format('Y-m-d')); ?></td>
              <td class="num"><?php echo e($item->end_date->format('Y-m-d')); ?></td>
              <td class="small"><?php echo e($item->targetLabel()); ?></td>
              <td class="small"><?php echo e($item->leaveType?->name_ar ?: '—'); ?></td>
              <td class="num"><?php echo e($item->records_count); ?></td>
              <td>
                <span class="badge <?php echo e($item->applied_at ? 'b-success' : 'b-neutral'); ?>">
                  <?php echo e($item->applied_at ? __('مطبَّق') : __('غير مطبَّق')); ?>

                </span>
              </td>
              <td>
                <div class="table-actions">
                  <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.announcements.show', $item)); ?>"><?php echo e(__('عرض')); ?></a>
                  <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('announcements.update')): ?>
                    <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.announcements.edit', $item)); ?>"><?php echo e(__('تعديل')); ?></a>
                  <?php endif; ?>
                  <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('announcements.delete')): ?>
                    <?php echo $__env->make('admin.partials.delete-form', [
                      'action' => route('admin.announcements.destroy', $item),
                      'confirm' => __('حذف الإعلان وسجلات الحضور المولّدة؟'),
                      'label' => __('حذف'),
                    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="8" class="muted" style="text-align:center;padding:30px"><?php echo e(__('لا توجد إعلانات بعد.')); ?></td></tr>
          <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php echo $__env->make('admin.partials.pagination', ['paginator' => $announcements], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/announcements/index.blade.php ENDPATH**/ ?>