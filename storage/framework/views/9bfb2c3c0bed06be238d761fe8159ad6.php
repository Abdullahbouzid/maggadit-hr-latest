<?php $__env->startSection('title', __('المستخدمون والأدوار')); ?>
<?php $__env->startSection('crumb', __('المستخدمون والأدوار')); ?>
<?php $__env->startSection('page', 'roles'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('المستخدمون والأدوار والصلاحيات')); ?></h1>
      <p class="page-desc"><?php echo e($users->total()); ?> <?php echo e(__('مستخدم ·')); ?> <?php echo e($roles->count()); ?> <?php echo e(__('أدوار · صلاحيات دقيقة لكل دور')); ?></p>
      <div class="page-actions">
      <a class="btn btn-primary" href="<?php echo e(route('admin.users.create')); ?>">
        <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-plus"></use></svg> <?php echo e(__('مستخدم جديد')); ?>

      </a>
    </div>
  </div>
  </div>

  <div class="grid g4 mb-16">
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $role): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <div class="card">
        <div class="card-body">
          <div class="row between">
            <b><?php echo e($role->name === 'super_admin' ? __('مدير النظام') : ($role->name === 'hr_manager' ? __('مدير الموارد البشرية') : ($role->name === 'branch_manager' ? __('مدير الفرع') : ($role->name === 'employee' ? __('موظف') : $role->name)))); ?></b>
            <span class="badge b-info"><?php echo e($role->permissions_count); ?> <?php echo e(__('صلاحية')); ?></span>
          </div>
          <div class="small muted mt-8"><?php echo e($role->users_count); ?> <?php echo e(__('مستخدم')); ?></div>
        </div>
      </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
  </div>

  <div class="card">
    <div class="card-head"><div class="card-title"><?php echo e(__('المستخدمون')); ?></div></div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th><?php echo e(__('المستخدم')); ?></th><th><?php echo e(__('البريد الإلكتروني')); ?></th><th><?php echo e(__('الموظف المرتبط')); ?></th><th><?php echo e(__('الأدوار')); ?></th><th><?php echo e(__('آخر دخول')); ?></th><th><?php echo e(__('إجراءات')); ?></th></tr></thead>
        <tbody>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <tr>
              <td>
                <div class="person">
                  <span class="avatar"><?php echo e(mb_substr($user->name, 0, 1)); ?></span>
                  <div><div class="p-name"><a href="<?php echo e(route('admin.users.show', $user)); ?>"><?php echo e($user->name); ?></a></div><div class="p-meta mono">#<?php echo e($user->id); ?></div></div>
                </div>
              </td>
              <td class="small mono"><?php echo e($user->email); ?></td>
              <td class="small"><?php echo e($user->employee?->full_name_ar ?? '—'); ?></td>
              <td>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $user->roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $role): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <span class="badge b-neutral"><?php echo e($role->name); ?></span>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
              </td>
              <td class="num small"><?php echo e($user->last_login_at ?? '—'); ?></td>
              <td><div class="table-actions">
                <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.users.show', $user)); ?>"><?php echo e(__('عرض')); ?></a>
                <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.users.edit', $user)); ?>"><?php echo e(__('تعديل')); ?></a>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('users.delete')): ?>
                  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($user->id !== auth()->id()): ?>
                    <?php echo $__env->make('admin.partials.delete-form', [
                      'action' => route('admin.users.destroy', $user),
                      'confirm' => __('حذف المستخدم').' '.$user->name.'؟',
                    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                  <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php endif; ?>
              </div></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php echo $__env->make('admin.partials.pagination', ['paginator' => $users], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/users/index.blade.php ENDPATH**/ ?>