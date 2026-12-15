<?php $__env->startSection('title', __('مستخدم')); ?>
<?php $__env->startSection('crumb', __('المستخدمون / عرض')); ?>
<?php $__env->startSection('page', 'roles'); ?>
<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div><h1 class="page-title"><?php echo e($user->name); ?></h1><p class="page-desc mono"><?php echo e($user->email); ?></p></div>
    <div class="page-actions">
      <a class="btn btn-primary" href="<?php echo e(route('admin.users.edit', $user)); ?>"><?php echo e(__('تعديل')); ?></a>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('users.delete')): ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($user->id !== auth()->id()): ?>
          <?php echo $__env->make('admin.partials.delete-form', [
            'action' => route('admin.users.destroy', $user),
            'confirm' => __('حذف المستخدم').' '.$user->name.'؟',
            'buttonClass' => 'btn btn-outline is-danger',
          ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      <?php endif; ?>
      <a class="btn btn-ghost" href="<?php echo e(route('admin.users.index')); ?>"><?php echo e(__('رجوع')); ?></a>
    </div>
  </div>

  <div class="grid g4 mb-16">
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('الموظف المرتبط')); ?></div><div class="stat-value" style="font-size:15px;margin-top:6px"><?php echo e($user->employee?->full_name_ar ?? '—'); ?></div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('الأدوار')); ?></div><div class="stat-value" style="font-size:15px;margin-top:6px"><?php echo e($user->roles->pluck('name')->join(__('، ')) ?: '—'); ?></div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('الحالة')); ?></div><div class="stat-value" style="font-size:15px;margin-top:6px"><?php echo e($user->is_active ? __('مفعّل') : __('موقوف')); ?></div></div></div></div>
    <div class="stat" style="padding:15px"><div class="stat-top"><div><div class="stat-label"><?php echo e(__('آخر دخول')); ?></div><div class="stat-value mono" style="font-size:13px;margin-top:6px"><?php echo e($user->last_login_at?->format('Y-m-d H:i') ?? '—'); ?></div></div></div></div>
  </div>

  <div class="card">
    <div class="card-head"><div class="card-title"><?php echo e(__('الصلاحيات الفعلية (')); ?><?php echo e($permissions->count()); ?>)</div></div>
    <div class="card-body">
      <div class="row wrap" style="gap:8px">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $permissions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $permission): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
          <span class="badge b-neutral"><?php echo e($permission); ?></span>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
          <span class="muted"><?php echo e(__('لا توجد صلاحيات.')); ?></span>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/users/show.blade.php ENDPATH**/ ?>