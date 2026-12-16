<?php $__env->startSection('title', __('الإشعارات')); ?>
<?php $__env->startSection('crumb', __('الإشعارات')); ?>
<?php $__env->startSection('page', 'notifications'); ?>

<?php $__env->startSection('content'); ?>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?php echo e(__('الإشعارات')); ?></h1>
      <p class="page-desc"><?php echo e($unread); ?> <?php echo e(__('إشعار غير مقروء · تُرسل تلقائياً عند الحضور والانصراف وطلبات الإجازة وحركات الأرصدة')); ?></p>
    </div>
    <div class="page-actions">
      <a class="btn <?php echo e(request('unread') ? 'btn-primary' : 'btn-outline'); ?>" href="<?php echo e(route('admin.notifications.index', ['unread' => 1])); ?>"><?php echo e(__('غير المقروءة')); ?></a>
      <a class="btn <?php echo e(request('unread') ? 'btn-outline' : 'btn-primary'); ?>" href="<?php echo e(route('admin.notifications.index')); ?>"><?php echo e(__('الكل')); ?></a>
      <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('notifications.delete')): ?>
        <?php echo $__env->make('admin.partials.delete-form', [
          'action' => route('admin.notifications.clear'),
          'confirm' => __('حذف كل الإشعارات المقروءة؟'),
          'label' => __('حذف المقروءة'),
          'buttonClass' => 'btn btn-outline is-danger',
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->make('admin.partials.delete-form', [
          'action' => route('admin.notifications.clear', ['all' => 1]),
          'confirm' => __('حذف جميع الإشعارات؟ لا يمكن التراجع.'),
          'label' => __('حذف الكل'),
          'buttonClass' => 'btn btn-outline is-danger',
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
      <?php endif; ?>
    </div>
  </div>

  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($announcements->isNotEmpty()): ?>
    <div class="card mb-16">
      <div class="card-head">
        <div class="card-title"><?php echo e(__('إعلانات الإجازات')); ?></div>
        <div class="right">
          <a class="btn btn-ghost btn-sm" href="<?php echo e(route('admin.announcements.index')); ?>"><?php echo e(__('كل الإعلانات')); ?></a>
        </div>
      </div>
      <div class="card-body" style="display:grid;gap:10px">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $announcements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <a class="announce-card is-pinned" href="<?php echo e(route('admin.announcements.show', $item)); ?>">
            <div class="stat-icon <?php echo e($item->as_holiday ? 'amber' : 'green'); ?>" style="width:36px;height:36px">
              <svg class="i i-sm"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-calendar-check"></use></svg>
            </div>
            <div style="flex:1;min-width:0">
              <div class="p-name"><?php echo e($item->title); ?></div>
              <div class="small muted">
                <?php echo e($item->start_date->format('Y-m-d')); ?> → <?php echo e($item->end_date->format('Y-m-d')); ?>

                · <?php echo e($item->daysCount()); ?> <?php echo e(__('يوم')); ?> · <?php echo e($item->targetLabel()); ?>

              </div>
            </div>
            <span class="badge b-info"><?php echo e($item->leaveType?->name_ar ?: __('إعلان')); ?></span>
          </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </div>
    </div>
  <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

  <div class="card">
    <div class="card-body">
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $notifications; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $notification): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <?php ($data = $notification->data ?? []); ?>
        <div class="row between" style="padding:14px 0;border-bottom:1px solid var(--line);gap:14px">
          <div class="row" style="gap:12px;align-items:flex-start">
            <div class="stat-icon <?php echo e($notification->read_at ? '' : 'green'); ?>" style="width:36px;height:36px">
              <svg class="i i-sm"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-bell"></use></svg>
            </div>
            <div>
              <div class="p-name" style="font-size:13.5px"><?php echo e($data['title'] ?? __('إشعار')); ?></div>
              <div class="small muted"><?php echo e($data['body'] ?? ''); ?></div>
            </div>
          </div>
          <div class="row" style="gap:12px;align-items:center">
            <div class="small muted num"><?php echo e($notification->created_at?->format('Y-m-d H:i')); ?></div>
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('notifications.delete')): ?>
              <?php echo $__env->make('admin.partials.delete-form', [
                'action' => route('admin.notifications.destroy', $notification->id),
                'confirm' => __('حذف هذا الإشعار؟'),
              ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div class="empty"><?php echo e(__('لا توجد إشعارات.')); ?></div>
      <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
    <?php echo $__env->make('admin.partials.pagination', ['paginator' => $notifications], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/notifications/index.blade.php ENDPATH**/ ?>