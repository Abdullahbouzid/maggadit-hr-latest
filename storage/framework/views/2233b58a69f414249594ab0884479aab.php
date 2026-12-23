<?php
  $totalEmployees = $totalEmployees ?? (int) $locations->sum('employees_count');
  $mapId = 'map-'.uniqid();
  $points = $locations->filter(fn ($l) => $l->latitude !== null && $l->longitude !== null)->map(fn ($l) => [
      'name' => $l->name_ar,
      'lat' => (float) $l->latitude,
      'lng' => (float) $l->longitude,
      'radius' => (int) $l->geofence_radius_m,
      'polygon' => $l->hasPolygon() ? $l->polygonPoints() : null,
      'allowedPolygon' => $l->hasPolygon() ? $l->allowedPolygonPoints() : null,
      'inset' => $l->hasPolygon() ? (int) round($l->insetMeters()) : 0,
      'area' => (int) round($l->geofenceAreaSqm()),
      'employees' => (int) ($l->employees_count ?? 0),
      'url' => $l->exists ? route('admin.locations.show', $l) : null,
  ])->values();
?>

<link rel="stylesheet" href="<?php echo e(asset('ui/vendor/leaflet/leaflet.css')); ?>">
<script src="<?php echo e(asset('ui/vendor/leaflet/leaflet.js')); ?>"></script>
<script src="<?php echo e(asset('ui/assets/map-tiles.js')); ?>"></script>

<div class="card">
  <div class="card-head">
    <div>
      <div class="card-title"><?php echo e(__('خريطة مواقع العمل')); ?></div>
      <div class="card-sub"><?php echo e($locations->count()); ?> <?php echo e(__('موقع ·')); ?> <?php echo e($totalEmployees); ?> <?php echo e(__('موظف · النطاق يُطبَّق على الخادم')); ?></div>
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
    <div id="<?php echo e($mapId); ?>" style="height:<?php echo e($mapHeight ?? 330); ?>px;border-radius:12px;z-index:0"></div>
  </div>
</div>

<?php if (! $__env->hasRenderedOnce('83280a56-6f95-4b37-9d7b-1d1414241dc6')): $__env->markAsRenderedOnce('83280a56-6f95-4b37-9d7b-1d1414241dc6'); ?>
  <?php $__env->startPush('scripts'); ?>
    <script>
      window.maggaditMaps = window.maggaditMaps || [];

      window.renderLocationsMap = function (elementId, points) {
        var el = document.getElementById(elementId);
        if (!el || !window.L) return;

        var map = L.map(el, { scrollWheelZoom: false, attributionControl: true });
        map.setView([32.8872, 13.1913], 7);
        window.MaggaditMap.attachTiles(map, {
          el: el,
          providers: <?php echo json_encode(config('hr.map.tiles'), 15, 512) ?>
        });

        var bounds = [];
        points.forEach(function (point) {
          var marker = L.marker([point.lat, point.lng]).addTo(map);
          var shape = point.polygon ? 'مضلع · ' + point.area.toLocaleString('en-US') + ' م²' : point.radius + ' م';
          var label = '<b>' + point.name + '</b><br>' + shape + ' · ' + point.employees + ' موظف';
          marker.bindPopup(point.url ? '<a href="' + point.url + '">' + label + '</a>' : label);

          if (point.polygon) {
            L.polygon(point.polygon, {
              color: '#6B1FBF',
              weight: 1.5,
              fillColor: '#6B1FBF',
              fillOpacity: 0.14
            }).addTo(map);
            if (point.allowedPolygon) {
              L.polygon(point.allowedPolygon, {
                color: '#17A06D',
                weight: 1.5,
                dashArray: '5 4',
                fillColor: '#17A06D',
                fillOpacity: 0.16
              }).addTo(map).bindPopup('منطقة القبول داخل الهامش ' + point.inset + ' م');
            }
            point.polygon.forEach(function (vertex) { bounds.push(vertex); });
          } else {
            L.circle([point.lat, point.lng], {
              radius: point.radius,
              color: '#6B1FBF',
              weight: 1.5,
              fillColor: '#6B1FBF',
              fillOpacity: 0.12
            }).addTo(map);
            bounds.push([point.lat, point.lng]);
          }
        });

        if (bounds.length === 1) {
          map.setView(bounds[0], 15);
        } else if (bounds.length > 1) {
          map.fitBounds(bounds, { padding: [30, 30] });
        } else {
          map.setView([32.8872, 13.1913], 11);
        }
      };
    </script>
  <?php $__env->stopPush(); ?>
<?php endif; ?>

<?php $__env->startPush('scripts'); ?>
  <script>
    window.renderLocationsMap(<?php echo json_encode($mapId, 15, 512) ?>, <?php echo json_encode($points, 15, 512) ?>);
  </script>
<?php $__env->stopPush(); ?>
<?php /**PATH /home/bouzid/Downloads/maggadit-hr-latest/resources/views/admin/partials/locations-map-live.blade.php ENDPATH**/ ?>