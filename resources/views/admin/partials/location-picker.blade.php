@php
  $pickerId = 'picker-'.uniqid();
  $initialPolygon = old('geofence_polygon', $location?->hasPolygon() ? json_encode($location->polygonPoints()) : null);
  $initialType = old('geofence_type', $location?->hasPolygon() ? 'polygon' : 'circle') === 'polygon' ? 'polygon' : 'circle';
  $tileProviders = config('hr.map.tiles');
@endphp

<link rel="stylesheet" href="{{ asset('ui/vendor/leaflet/leaflet.css') }}">
<script src="{{ asset('ui/vendor/leaflet/leaflet.js') }}"></script>
<script src="{{ asset('ui/assets/map-tiles.js') }}"></script>

<div class="card mt-16" id="{{ $pickerId }}-card">
  <div class="card-head">
    <div>
      <div class="card-title">{{ __('تحديد النطاق الجغرافي') }}</div>
      <div class="card-sub">{{ __('اختر «مركزي» بمسافة حول نقطة المركز، أو «مضلع» يطابق حدود الموقع. النطاق المختار هو ما يُطبَّق على البصمة.') }}</div>
    </div>
    <div class="right">
      <button type="button" class="btn btn-ghost btn-sm" id="{{ $pickerId }}-locate">
        <svg class="i i-sm"><use href="{{ asset('ui/assets/icons.svg') }}#i-crosshair"></use></svg> {{ __('استخدم موقعي الحالي') }}
      </button>
    </div>
  </div>
  <div class="card-body tight">
    <div class="seg mb-16" role="tablist" aria-label="{{ __('نوع النطاق الجغرافي') }}">
      <button type="button" class="seg-item" role="tab" data-geofence-mode="circle">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-target"></use></svg>
        <span>{{ __('مركزي: نقطة المركز + المسافة') }}</span>
      </button>
      <button type="button" class="seg-item" role="tab" data-geofence-mode="polygon">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-route"></use></svg>
        <span>{{ __('مضلع: حدود الموقع') }}</span>
      </button>
    </div>

    <input type="hidden" name="geofence_type" id="{{ $pickerId }}-type" value="{{ $initialType }}">
    <input type="hidden" name="geofence_polygon" id="{{ $pickerId }}-polygon" value="{{ $initialPolygon }}">

    <div id="{{ $pickerId }}" style="height:400px;border-radius:12px;z-index:0;overflow:hidden"></div>

    <div class="row wrap mt-8" id="{{ $pickerId }}-polygon-tools" style="gap:8px;display:none">
      <button type="button" class="btn btn-ghost btn-sm" data-polygon="undo">{{ __('تراجع عن آخر رأس') }}</button>
      <button type="button" class="btn btn-ghost btn-sm" data-polygon="clear">{{ __('مسح الرسم') }}</button>
      <span class="small muted" id="{{ $pickerId }}-polygon-info">{{ __('انقر على الخريطة لإضافة رؤوس المضلع (٣ رؤوس على الأقل).') }}</span>
    </div>

    <div class="small muted mt-8" id="{{ $pickerId }}-circle-info"></div>
  </div>
</div>

@push('scripts')
  <script>
    (function () {
      var el = document.getElementById(@json($pickerId));
      if (!el) return;
      if (!window.L || !el.clientHeight) {
        el.innerHTML = '<div style="display:grid;place-items:center;height:100%;padding:18px;text-align:center;font-size:12px;color:#6b6874">' +
          @json(__('تعذّر تحميل مكتبة الخريطة. يمكنك إدخال الإحداثيات والنطاق يدوياً في الحقول أعلاه.')) + '</div>';
        return;
      }

      var latInput = document.querySelector('input[name="latitude"]');
      var lngInput = document.querySelector('input[name="longitude"]');
      var radiusInput = document.querySelector('input[name="geofence_radius_m"]');
      var typeInput = document.getElementById(@json($pickerId.'-type'));
      var polygonInput = document.getElementById(@json($pickerId.'-polygon'));
      var tools = document.getElementById(@json($pickerId.'-polygon-tools'));
      var info = document.getElementById(@json($pickerId.'-polygon-info'));
      var circleInfo = document.getElementById(@json($pickerId.'-circle-info'));
      var locateBtn = document.getElementById(@json($pickerId.'-locate'));
      var radiusField = radiusInput ? radiusInput.closest('.field') : null;
      var providers = @json($tileProviders);

      var lat = parseFloat(latInput && latInput.value) || 32.8872;
      var lng = parseFloat(lngInput && lngInput.value) || 13.1913;
      var radius = parseInt(radiusInput && radiusInput.value, 10) || 100;

      var map = L.map(el, { scrollWheelZoom: true, zoomControl: true });
      map.setView([lat, lng], 16);

      window.MaggaditMap.attachTiles(map, { el: el, providers: providers });

      var marker = L.marker([lat, lng], { draggable: true }).addTo(map);
      var circle = L.circle([lat, lng], {
        radius: radius,
        color: '#7C5CA8',
        weight: 2,
        fillColor: '#7C5CA8',
        fillOpacity: 0.14
      }).addTo(map);

      var polygonLayer = null;
      var vertexLayer = L.layerGroup().addTo(map);
      var points = [];

      try {
        points = JSON.parse(polygonInput && polygonInput.value ? polygonInput.value : '[]') || [];
      } catch (e) { points = []; }

      function isPolygonMode() {
        return typeInput && typeInput.value === 'polygon';
      }

      function centroid(list) {
        var sumLat = 0, sumLng = 0;
        list.forEach(function (p) { sumLat += p[0]; sumLng += p[1]; });
        return [sumLat / list.length, sumLng / list.length];
      }

      function maxRadius(list, center) {
        var max = 0;
        list.forEach(function (p) {
          var d = map.distance(L.latLng(center[0], center[1]), L.latLng(p[0], p[1]));
          if (d > max) max = d;
        });
        return Math.max(10, Math.ceil(max));
      }

      function areaOf(list) {
        var meanLat = list.reduce(function (acc, p) { return acc + p[0]; }, 0) / list.length;
        var mLat = 110540, mLng = 111320 * Math.cos(meanLat * Math.PI / 180);
        var area = 0;
        for (var i = 0; i < list.length; i++) {
          var a = list[i], b = list[(i + 1) % list.length];
          area += (a[1] * mLng) * (b[0] * mLat) - (b[1] * mLng) * (a[0] * mLat);
        }
        return Math.abs(area) / 2;
      }

      function renderCircleInfo() {
        if (!circleInfo) return;
        if (isPolygonMode()) { circleInfo.textContent = ''; return; }
        var value = Math.round(circle.getRadius());
        var slack = parseInt(@json((int) config('hr.attendance.geofence_slack_m', 25)), 10);
        circleInfo.textContent = @json(__('السماح حتى')) + ' ' + value + ' ' + @json(__('متر من المركز'))
          + ' · ' + @json(__('يُضاف هامش دقة GPS حتى')) + ' ' + slack + ' ' + @json(__('متر'));
      }

      function renderPolygon() {
        if (polygonLayer) { map.removeLayer(polygonLayer); polygonLayer = null; }
        vertexLayer.clearLayers();

        if (points.length === 0) {
          if (info) info.textContent = @json(__('انقر على الخريطة لإضافة رؤوس المضلع (٣ رؤوس على الأقل).'));
          if (polygonInput) polygonInput.value = '';
          return;
        }

        points.forEach(function (p) {
          L.circleMarker([p[0], p[1]], {
            radius: 5, color: '#7C5CA8', weight: 2, fillColor: '#fff', fillOpacity: 1
          }).addTo(vertexLayer);
        });

        var latlngs = points.map(function (p) { return [p[0], p[1]]; });
        if (points.length >= 3) {
          polygonLayer = L.polygon(latlngs, {
            color: '#7C5CA8', weight: 2, fillColor: '#7C5CA8', fillOpacity: 0.16
          }).addTo(map);
        } else {
          polygonLayer = L.polyline(latlngs, { color: '#7C5CA8', weight: 2, dashArray: '6 6' }).addTo(map);
        }

        var center = centroid(points);
        if (latInput) latInput.value = center[0].toFixed(7);
        if (lngInput) lngInput.value = center[1].toFixed(7);
        if (radiusInput) radiusInput.value = maxRadius(points, center);
        if (polygonInput) polygonInput.value = JSON.stringify(points.map(function (p) {
          return [parseFloat(p[0].toFixed(7)), parseFloat(p[1].toFixed(7))];
        }));

        if (info) {
          var text = @json(__('عدد الرؤوس')) + ': ' + points.length;
          if (points.length >= 3) {
            text += ' · ' + @json(__('المساحة')) + ': ' + Math.round(areaOf(points)).toLocaleString('en-US') + ' م²';
          } else {
            text += ' · ' + @json(__('أضف رأساً آخر على الأقل.'));
          }
          info.textContent = text;
        }
      }

      function applyMode() {
        var polygon = isPolygonMode();

        if (tools) tools.style.display = polygon ? 'flex' : 'none';
        if (radiusField) radiusField.style.display = polygon ? 'none' : '';
        marker.setOpacity(polygon ? 0 : 1);

        if (polygon) {
          if (map.hasLayer(circle)) map.removeLayer(circle);
          map.getContainer().style.cursor = 'crosshair';
          if (points.length >= 3) {
            var center = centroid(points);
            map.fitBounds(points, { padding: [30, 30] });
            if (latInput) latInput.value = center[0].toFixed(7);
            if (lngInput) lngInput.value = center[1].toFixed(7);
          }
          renderPolygon();
        } else {
          map.getContainer().style.cursor = '';
          vertexLayer.clearLayers();
          if (polygonLayer) { map.removeLayer(polygonLayer); polygonLayer = null; }
          if (polygonInput) polygonInput.value = '';
          if (!map.hasLayer(circle)) circle.addTo(map);
          circle.setLatLng(marker.getLatLng());
          circle.setRadius(parseInt(radiusInput && radiusInput.value, 10) || 100);
          map.panTo(marker.getLatLng());
        }

        renderCircleInfo();

        document.querySelectorAll('[data-geofence-mode]').forEach(function (btn) {
          var isActive = btn.dataset.geofenceMode === (typeInput ? typeInput.value : 'circle');
          btn.classList.toggle('is-active', isActive);
          btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });
      }

      function syncInputs() {
        var position = marker.getLatLng();
        if (latInput) latInput.value = position.lat.toFixed(7);
        if (lngInput) lngInput.value = position.lng.toFixed(7);
      }

      function moveTo(position) {
        marker.setLatLng(position);
        circle.setLatLng(position);
        syncInputs();
        renderCircleInfo();
      }

      map.on('click', function (event) {
        if (isPolygonMode()) {
          points.push([event.latlng.lat, event.latlng.lng]);
          renderPolygon();
          return;
        }
        moveTo(event.latlng);
      });

      marker.on('drag', function () {
        if (isPolygonMode()) return;
        circle.setLatLng(marker.getLatLng());
        syncInputs();
      });

      if (radiusInput) {
        radiusInput.addEventListener('input', function () {
          var value = Math.max(1, parseInt(radiusInput.value, 10) || 1);
          if (!isPolygonMode()) { circle.setRadius(value); renderCircleInfo(); }
        });
      }

      if (latInput) latInput.addEventListener('change', function () {
        var la = parseFloat(latInput.value);
        if (!isNaN(la) && !isPolygonMode()) {
          marker.setLatLng([la, marker.getLatLng().lng]);
          circle.setLatLng(marker.getLatLng());
          map.panTo(marker.getLatLng());
        }
      });
      if (lngInput) lngInput.addEventListener('change', function () {
        var ln = parseFloat(lngInput.value);
        if (!isNaN(ln) && !isPolygonMode()) {
          marker.setLatLng([marker.getLatLng().lat, ln]);
          circle.setLatLng(marker.getLatLng());
          map.panTo(marker.getLatLng());
        }
      });

      document.querySelectorAll('[data-geofence-mode]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          if (!typeInput) return;
          typeInput.value = btn.dataset.geofenceMode;
          applyMode();
          setTimeout(function () { map.invalidateSize(); }, 60);
        });
      });

      document.querySelectorAll('[data-polygon]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          if (btn.dataset.polygon === 'undo') {
            points.pop();
          } else {
            points = [];
          }
          renderPolygon();
        });
      });

      if (locateBtn) {
        locateBtn.addEventListener('click', function () {
          if (!navigator.geolocation) return;
          locateBtn.disabled = true;
          navigator.geolocation.getCurrentPosition(function (position) {
            var point = [position.coords.latitude, position.coords.longitude];
            if (isPolygonMode()) {
              points.push(point);
              renderPolygon();
              map.setView(point, 18);
            } else {
              moveTo(L.latLng(point[0], point[1]));
              map.setView(point, 18);
            }
            locateBtn.disabled = false;
          }, function () {
            locateBtn.disabled = false;
            alert(@json(__('تعذر الحصول على موقعك. تحقق من صلاحية الموقع في المتصفح.')));
          }, { enableHighAccuracy: true, timeout: 10000 });
        });
      }

      applyMode();

      if (isPolygonMode() && points.length >= 3) {
        map.fitBounds(points, { padding: [40, 40], maxZoom: 19 });
      }

      setTimeout(function () {
        map.invalidateSize();
        if (isPolygonMode() && points.length >= 3) {
          map.fitBounds(points, { padding: [40, 40], maxZoom: 19 });
        }
      }, 120);
    })();
  </script>
@endpush
