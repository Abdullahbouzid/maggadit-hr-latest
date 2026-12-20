<?php ($pickerId = 'picker-'.uniqid()); ?>

<link rel="stylesheet" href="<?php echo e(asset('ui/vendor/leaflet/leaflet.css')); ?>">
<script src="<?php echo e(asset('ui/vendor/leaflet/leaflet.js')); ?>"></script>

<div class="card mt-16">
  <div class="card-head">
    <div>
      <div class="card-title"><?php echo e(__('تحديد الموقع والنطاق على الخريطة')); ?></div>
      <div class="card-sub"><?php echo e(__('انقر على الخريطة لتحديد الموقع، أو اسحب الدائرة لتغيير نطاق السماح.')); ?></div>
    </div>
    <div class="right">
      <button type="button" class="btn btn-ghost btn-sm" id="<?php echo e($pickerId); ?>-locate">
        <svg class="i i-sm"><use href="<?php echo e(asset('ui/assets/icons.svg')); ?>#i-crosshair"></use></svg> <?php echo e(__('استخدم موقعي الحالي')); ?>

      </button>
    </div>
  </div>
  <div class="card-body tight">
    <div id="<?php echo e($pickerId); ?>" style="height:360px;border-radius:12px;z-index:0"></div>
  </div>
</div>

<?php $__env->startPush('scripts'); ?>
  <script>
    (function () {
      var el = document.getElementById(<?php echo json_encode($pickerId, 15, 512) ?>);
      if (!el || !window.L) return;

      var latInput = document.querySelector('input[name="latitude"]');
      var lngInput = document.querySelector('input[name="longitude"]');
      var radiusInput = document.querySelector('input[name="geofence_radius_m"]');
      var locateBtn = document.getElementById(<?php echo json_encode($pickerId.'-locate', 15, 512) ?>);

      var lat = parseFloat(latInput && latInput.value) || 32.8872;
      var lng = parseFloat(lngInput && lngInput.value) || 13.1913;
      var radius = parseInt(radiusInput && radiusInput.value, 10) || 100;

      var map = L.map(el, { scrollWheelZoom: true });
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
      }).addTo(map);

      var marker = L.marker([lat, lng], { draggable: true }).addTo(map);
      var circle = L.circle([lat, lng], {
        radius: radius,
        color: '#6B1FBF',
        weight: 2,
        fillColor: '#6B1FBF',
        fillOpacity: 0.12
      }).addTo(map);

      map.setView([lat, lng], 15);

      function syncInputs() {
        var position = marker.getLatLng();
        if (latInput) latInput.value = position.lat.toFixed(7);
        if (lngInput) lngInput.value = position.lng.toFixed(7);
      }

      function moveTo(position) {
        marker.setLatLng(position);
        circle.setLatLng(position);
        syncInputs();
      }

      map.on('click', function (event) { moveTo(event.latlng); });
      marker.on('drag', function () {
        circle.setLatLng(marker.getLatLng());
        syncInputs();
      });

      if (radiusInput) {
        radiusInput.addEventListener('input', function () {
          var value = parseInt(radiusInput.value, 10) || 10;
          circle.setRadius(value);
        });
      }

      if (latInput) latInput.addEventListener('change', function () {
        var la = parseFloat(latInput.value);
        if (!isNaN(la)) { marker.setLatLng([la, marker.getLatLng().lng]); circle.setLatLng(marker.getLatLng()); map.panTo(marker.getLatLng()); }
      });
      if (lngInput) lngInput.addEventListener('change', function () {
        var ln = parseFloat(lngInput.value);
        if (!isNaN(ln)) { marker.setLatLng([marker.getLatLng().lat, ln]); circle.setLatLng(marker.getLatLng()); map.panTo(marker.getLatLng()); }
      });

      if (locateBtn) {
        locateBtn.addEventListener('click', function () {
          if (!navigator.geolocation) return;
          locateBtn.disabled = true;
          navigator.geolocation.getCurrentPosition(function (position) {
            var point = [position.coords.latitude, position.coords.longitude];
            moveTo(L.latLng(point[0], point[1]));
            map.setView(point, 17);
            locateBtn.disabled = false;
          }, function () {
            locateBtn.disabled = false;
            alert('<?php echo e(__('تعذر الحصول على موقعك. تحقق من صلاحية الموقع في المتصفح.')); ?>');
          }, { enableHighAccuracy: true, timeout: 10000 });
        });
      }
    })();
  </script>
<?php $__env->stopPush(); ?>
<?php /**PATH /home/u944106082/domains/attendance.maggadit-projects.com/public_html/resources/views/admin/partials/location-picker.blade.php ENDPATH**/ ?>