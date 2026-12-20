<form class="inline-form" method="POST" action="<?php echo e($action); ?>" data-confirm="<?php echo e($confirm); ?>">
  <?php echo csrf_field(); ?>
  <?php echo method_field('DELETE'); ?>
  <button class="<?php echo e($buttonClass ?? 'btn btn-ghost btn-sm is-danger'); ?>" type="submit"><?php echo e($label ?? __('حذف')); ?></button>
</form>
<?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/partials/delete-form.blade.php ENDPATH**/ ?>