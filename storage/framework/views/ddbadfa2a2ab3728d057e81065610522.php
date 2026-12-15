<?php
  $totalEmployees = $totalEmployees ?? (int) $locations->sum('employees_count');
  $pinTones = ['', 'green', 'amber', 'blue', 'green'];

  $lats = $locations->pluck('latitude')->filter()->map(fn ($v) => (float) $v);
  $lngs = $locations->pluck('longitude')->filter()->map(fn ($v) => (float) $v);
  $minLat = $lats->min() ?? 0;
  $maxLat = $lats->max() ?? 0;
  $minLng = $lngs->min() ?? 0;
  $maxLng = $lngs->max() ?? 0;
  $fallback = [[28, 34], [60, 22], [72, 58], [44, 74], [18, 62]];
?>

<div class="card">
  <div class="card-head">
    <div>
      <div class="card-title"><?php echo e(__('خريطة مواقع العمل')); ?></div>
      <div class="card-sub"><?php echo e($locations->count()); ?> <?php echo e(__('مواقع نشطة ·')); ?> <?php echo e($totalEmployees); ?> <?php echo e(__('موظف · النطاق يُطبَّق على الخادم')); ?></div>
    </div>
    <div class="right">
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($showManageLink ?? false): ?>
        <a href="<?php echo e(route('admin.locations.index')); ?>" class="btn btn-ghost btn-sm">
          <?php echo e(__('عرض الكل')); ?> <svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-arrow-left"></use></svg>
        </a>
      <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
  </div>
  <div class="card-body tight">
    <div class="map-canvas" style="min-height:<?php echo e($mapHeight ?? 330); ?>px">
      <svg class="map-bg" viewBox="0 0 800 340" preserveAspectRatio="xMidYMid slice">
        <rect width="800" height="340" fill="#ECEAEF"/>
        <path d="M0 250 Q140 220 250 260 T520 250 T800 280 L800 340 L0 340 Z" fill="#E3E7EA"/>
        <path d="M120 0 L180 120 L150 340" stroke="#fff" stroke-width="14" fill="none"/>
        <path d="M0 120 L800 90" stroke="#fff" stroke-width="12" fill="none"/>
        <path d="M0 205 L800 190" stroke="#fff" stroke-width="8" fill="none"/>
        <path d="M430 0 L470 340" stroke="#fff" stroke-width="10" fill="none"/>
        <path d="M620 0 L660 340" stroke="#fff" stroke-width="7" fill="none"/>
        <path d="M240 0 L300 340" stroke="#fff" stroke-width="6" fill="none"/>
        <rect x="510" y="205" width="120" height="80" rx="6" fill="#DDE7DC"/>
        <rect x="60" y="230" width="90" height="60" rx="6" fill="#DDE7DC"/>
        <rect x="300" y="20" width="90" height="55" rx="6" fill="#E4E0EC"/>
        <rect x="520" y="20" width="80" height="45" rx="6" fill="#E4E0EC"/>
        <circle cx="700" cy="250" r="55" fill="#D8E6EF"/>
        <text x="700" y="255" text-anchor="middle" font-family="Tajawal" font-size="10" fill="#8FA9BA"><?php echo e(__('بحيرة')); ?></text>
      </svg>

      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $locations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $location): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php
          $latSpan = max($maxLat - $minLat, 0.0001);
          $lngSpan = max($maxLng - $minLng, 0.0001);
          $hasSpread = ($maxLat - $minLat) > 0.0001 || ($maxLng - $minLng) > 0.0001;

          if ($hasSpread && $location->latitude !== null && $location->longitude !== null) {
              $left = 18 + ((($maxLng - (float) $location->longitude) / $lngSpan) * 60);
              $top = 20 + ((($maxLat - (float) $location->latitude) / $latSpan) * 50);
          } else {
              [$left, $top] = $fallback[$index % count($fallback)];
          }

          $tone = $pinTones[$index % count($pinTones)];
          $ring = min(170, 70 + (int) $location->geofence_radius_m);
        ?>
        <div class="geofence" style="width:<?php echo e($ring); ?>px;height:<?php echo e($ring); ?>px;left:<?php echo e(round($left, 1)); ?>%;top:<?php echo e(round($top, 1)); ?>%"></div>
        <div class="map-pin" style="left:<?php echo e(round($left, 1)); ?>%;top:<?php echo e(round($top, 1)); ?>%">
          <div class="pin <?php echo e($tone); ?>"><svg class="i"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-building"></use></svg></div>
          <div class="pin-label"><?php echo e($location->name_ar); ?> · <?php echo e($location->geofence_radius_m); ?><?php echo e(__('م')); ?></div>
        </div>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

      <div class="map-legend">
        <span><i style="background:#8A6BAE"></i><?php echo e(__('مقر رئيسي')); ?></span>
        <span><i style="background:#17A06D"></i><?php echo e(__('فرع')); ?></span>
        <span><i style="background:#D98A0B"></i><?php echo e(__('مخزن / نقطة بيع')); ?></span>
      </div>
      <div class="map-tools">
        <button type="button"><svg class="i i-sm"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-plus"></use></svg></button>
        <button type="button"><svg class="i i-sm"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-minus"></use></svg></button>
        <button type="button"><svg class="i i-sm"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-navigation"></use></svg></button>
      </div>
    </div>
  </div>
</div>
<?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/partials/locations-map.blade.php ENDPATH**/ ?>