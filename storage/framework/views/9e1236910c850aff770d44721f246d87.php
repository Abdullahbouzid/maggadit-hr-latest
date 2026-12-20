<?php $__env->startSection('title', __('الأقسام والمسميات')); ?>
<?php $__env->startSection('crumb', __('الأقسام والمسميات')); ?>
<?php $__env->startSection('page', 'departments'); ?>

<?php $__env->startPush('head'); ?>
<style>
  .org { display:flex; flex-direction:column; align-items:center; gap:0; }
  .org-node { background:#fff; border:1px solid var(--line); border-radius:12px; padding:12px 18px; box-shadow:var(--shadow-sm); text-align:center; min-width:180px; position:relative; transition:border-color .15s; }
  a.org-node:hover { border-color:var(--brand-400); }
  .org-node.root { background:var(--brand-900); color:#fff; border-color:var(--brand-900); }
  .org-node .on-t { font-weight:700; font-size:13.5px; }
  .org-node .on-s { font-size:11px; color:var(--ink-400); }
  .org-node.root .on-s { color:rgba(255,255,255,.55); }
  .org-line { width:2px; height:22px; background:var(--line-strong); }
  .org-row { display:flex; gap:14px; flex-wrap:wrap; justify-content:center; position:relative; padding-top:22px; }
  .org-row::before { content:""; position:absolute; top:0; left:10%; right:10%; height:2px; background:var(--line-strong); }
  .org-row > *::before { content:""; position:absolute; top:-22px; left:50%; width:2px; height:22px; background:var(--line-strong); }
  .org-branch { display:flex; flex-direction:column; align-items:center; position:relative; }
  .org-branch > .org-row { padding-top:22px; }
  .org-branch > .org-row::before { left:20%; right:20%; }
  .form-card { scroll-margin-top:90px; }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('الأقسام والمسميات الوظيفية')); ?></h1>
      <p class="page-desc"><?php echo e(__('الهيكل التنظيمي للمؤسسة ·')); ?> <?php echo e($departments->count()); ?> <?php echo e(__('أقسام ·')); ?> <?php echo e($positions->count()); ?> <?php echo e(__('مسمى وظيفي ·')); ?> <?php echo e($totalEmployees); ?> <?php echo e(__('موظف')); ?></p>
    </div>
    <div class="page-actions">
      <a class="btn btn-outline" href="<?php echo e(route('admin.job-positions.create')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-plus"></use></svg> <?php echo e(__('مسمى وظيفي')); ?>

      </a>
      <a class="btn btn-primary" href="<?php echo e(route('admin.departments.create')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-plus"></use></svg> <?php echo e(__('قسم جديد')); ?>

      </a>
    </div>
  </div>

  <div class="card mb-16">
    <div class="card-head">
      <div class="card-title"><?php echo e(__('الهيكل التنظيمي')); ?></div>
      <div class="right"><span class="badge b-neutral no-dot"><?php echo e($departments->count()); ?> <?php echo e(__('أقسام ·')); ?> <?php echo e($totalEmployees); ?> <?php echo e(__('موظف')); ?></span></div>
    </div>
    <div class="card-body" style="padding:26px 20px 30px">
      <div class="org">
        <div class="org-node root">
          <div class="on-t"><?php echo e(__('الإدارة العامة')); ?></div>
          <div class="on-s">Maggadit HR · <?php echo e($totalEmployees); ?> <?php echo e(__('موظف')); ?></div>
        </div>

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($roots->isNotEmpty()): ?>
          <div class="org-line"></div>
          <div class="org-row">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $roots; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $root): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <div class="org-branch">
                <a class="org-node" href="<?php echo e(route('admin.departments.show', $root)); ?>">
                  <div class="on-t"><?php echo e($root->name_ar); ?></div>
                  <div class="on-s"><?php echo e($root->employees_count); ?> <?php echo e(__('موظف ·')); ?> <?php echo e($root->positions_count); ?> <?php echo e(__('مسميات')); ?></div>
                </a>

                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($root->children->isNotEmpty()): ?>
                  <div class="org-line"></div>
                  <div class="org-row">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $root->children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                      <a class="org-node" href="<?php echo e(route('admin.departments.show', $child)); ?>">
                        <div class="on-t"><?php echo e($child->name_ar); ?></div>
                        <div class="on-s"><?php echo e($child->employees_count); ?> <?php echo e(__('موظف ·')); ?> <?php echo e($child->positions_count); ?> <?php echo e(__('مسميات')); ?></div>
                      </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                  </div>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
              </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="split-even">
    <div class="card">
      <div class="card-head">
        <div class="card-title"><?php echo e(__('الأقسام')); ?></div>
        <div class="right"><a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.departments.create')); ?>"><?php echo e(__('إضافة قسم')); ?></a></div>
      </div>
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr><th><?php echo e(__('القسم')); ?></th><th><?php echo e(__('المدير')); ?></th><th><?php echo e(__('الموظفون')); ?></th><th><?php echo e(__('الحالة')); ?></th><th></th></tr></thead>
          <tbody>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $departments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $department): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
              <tr>
                <td>
                  <b><?php echo e($department->name_ar); ?></b>
                  <div class="sub mono"><?php echo e($department->code); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($department->parent): ?> · <?php echo e($department->parent->name_ar); ?><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></div>
                </td>
                <td class="small"><?php echo e($department->manager?->full_name_ar ?? '—'); ?></td>
                <td class="num"><?php echo e($department->employees_count); ?></td>
                <td>
                  <span class="badge <?php echo e($department->is_active ? 'b-success' : 'b-neutral'); ?>"><?php echo e($department->is_active ? __('نشط') : __('موقوف')); ?></span>
                </td>
                <td>
                  <div class="table-actions">
                    <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.departments.show', $department)); ?>"><?php echo e(__('عرض')); ?></a>
                    <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.departments.edit', $department)); ?>"><?php echo e(__('تعديل')); ?></a>
                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('departments.delete')): ?>
                      <?php echo $__env->make('admin.partials.delete-form', [
                        'action' => route('admin.departments.destroy', $department),
                        'confirm' => __('حذف قسم').' '.$department->name_ar.'؟ '.__('لا يمكن الحذف إذا كان القسم يحتوي على موظفين.'),
                      ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
              <tr><td colspan="5" class="muted" style="text-align:center;padding:26px"><?php echo e(__('لا توجد أقسام.')); ?></td></tr>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <div class="card-title"><?php echo e(__('المسميات الوظيفية')); ?></div>
        <div class="right">
          <span class="badge b-neutral no-dot"><?php echo e($positions->count()); ?> <?php echo e(__('مسمى')); ?></span>
          <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.job-positions.create')); ?>"><?php echo e(__('مسمى جديد')); ?></a>
        </div>
      </div>
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr><th><?php echo e(__('المسمى')); ?></th><th><?php echo e(__('القسم')); ?></th><th><?php echo e(__('الموظفون')); ?></th><th></th></tr></thead>
          <tbody>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $positions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $position): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
              <tr>
                <td>
                  <b><?php echo e($position->title_ar); ?></b>
                  <div class="sub mono"><?php echo e($position->code); ?></div>
                </td>
                <td class="small muted"><?php echo e($position->department?->name_ar ?? '—'); ?></td>
                <td class="num"><?php echo e($position->employees_count); ?></td>
                <td>
                  <div class="table-actions">
                    <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.job-positions.show', $position)); ?>"><?php echo e(__('عرض')); ?></a>
                    <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.job-positions.edit', $position)); ?>"><?php echo e(__('تعديل')); ?></a>
                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('job-positions.delete')): ?>
                      <?php echo $__env->make('admin.partials.delete-form', [
                        'action' => route('admin.job-positions.destroy', $position),
                        'confirm' => __('حذف المسمى الوظيفي').' '.$position->title_ar.'؟',
                      ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
              <tr><td colspan="4" class="muted" style="text-align:center;padding:26px"><?php echo e(__('لا توجد مسميات.')); ?></td></tr>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/departments/index.blade.php ENDPATH**/ ?>