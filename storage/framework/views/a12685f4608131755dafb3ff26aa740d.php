<?php ($user = $user ?? null); ?>
<form method="POST" action="<?php echo e($user ? route('admin.users.update', $user) : route('admin.users.store')); ?>">
  <?php echo csrf_field(); ?>
  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($user): ?> <?php echo method_field('PUT'); ?> <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
  <div class="form-grid three">
    <div class="field"><label><?php echo e(__('الاسم')); ?></label><input class="input" name="name" value="<?php echo e(old('name', $user?->name)); ?>" required></div>
    <div class="field"><label><?php echo e(__('البريد الإلكتروني')); ?></label><input class="input mono" type="email" name="email" value="<?php echo e(old('email', $user?->email)); ?>" required></div>
    <div class="field">
      <label><?php echo e(__('كلمة المرور')); ?> <?php echo e($user ? __('(اتركها فارغة للإبقاء)') : ''); ?></label>
      <input class="input mono" type="password" name="password" <?php if(! $user): echo 'required'; endif; ?> autocomplete="new-password">
    </div>
    <div class="field">
      <label><?php echo e(__('الموظف المرتبط')); ?></label>
      <select class="select" name="employee_id">
        <option value=""><?php echo e(__('بدون')); ?></option>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $employee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($employee->id); ?>" <?php if((int) old('employee_id', $user?->employee?->id) === $employee->id): echo 'selected'; endif; ?>><?php echo e($employee->employee_number); ?> — <?php echo e($employee->full_name_ar); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </select>
    </div>
    <div class="field">
      <label><?php echo e(__('الحالة')); ?></label>
      <label class="row" style="gap:8px;align-items:center;height:42px">
        <input type="checkbox" name="is_active" value="1" <?php if(old('is_active', $user?->is_active ?? true)): echo 'checked'; endif; ?>> <?php echo e(__('مفعّل')); ?>

      </label>
    </div>
  </div>

  <div class="divider mt-16"></div>
  <div class="card-title" style="font-size:13px;margin-bottom:10px"><?php echo e(__('الأدوار')); ?></div>
  <div class="row wrap" style="gap:16px">
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $role): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <label class="small" style="display:flex;gap:6px;align-items:center">
        <input type="checkbox" name="roles[]" value="<?php echo e($role->name); ?>"
          <?php if(in_array($role->name, old('roles', $user?->roles->pluck('name')->all() ?? []), true)): echo 'checked'; endif; ?>
          style="accent-color:var(--brand-500);width:16px;height:16px">
        <?php echo e($role->name); ?>

      </label>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
  </div>

  <div class="row mt-16">
    <button class="btn btn-primary" type="submit"><?php echo e($user ? __('حفظ التعديلات') : __('إنشاء المستخدم')); ?></button>
    <a class="btn btn-ghost" href="<?php echo e($user ? route('admin.users.show', $user) : route('admin.users.index')); ?>"><?php echo e(__('إلغاء')); ?></a>
  </div>
</form>
<?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/users/_form.blade.php ENDPATH**/ ?>