@php
  $pickerId = 'picker-'.uniqid();
  $initialPolygon = old('geofence_polygon', $location?->hasPolygon() ? json_encode($location->polygonPoints()) : null);
  $initialType = old('geofence_type', $location?->geofence_type ?? 'circle');
@endphp

<link rel="stylesheet" href="{{ asset('ui/vendor/leaflet/leaflet.css') }}">
<script src="{{ asset('ui/vendor/leaflet/leaflet.js') }}"></script>

<div class="card mt-16" id="{{ $pickerId }}-card">
  <div class="card-head">
    <div>
      <div class="card-title">{{ __('تحديد النطاق الجغرافي') }}</div>
      <div class="card-sub">{{ __('اختر دائرة بالمركز ونصف القطر، أو ارسم مضلعاً دقيقاً يطابق حدود الموقع.') }}</div>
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
        <span>{{ __('دائرة: مركز + نطاق') }}</span>
      </button>
      <button type="button" class="seg-item" role="tab" data-geofence-mode="polygon">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-route"></use></svg>
        <span>{{ __('مضلع: رسم دقيق') }}</span>
      </button>
      <button type="button" class="seg-item" role="tab" data-geofence-mode="drawn">
        <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-edit"></use></svg>
        <span>{{ __('رسم حر: تتبّع الحدود') }}</span>
      </button>
    </div>

    <input type="hidden" name="geofence_type" id="{{ $pickerId }}-type" value="{{ $initialType }}">
    <input type="hidden" name="geofence_polygon" id="{{ $pickerId }}-polygon" value="{{ $initialPolygon }}">

    <div id="{{ $pickerId }}" style="height:380px;border-radius:12px;z-index:0"></div>

    <div class="row wrap mt-8" id="{{ $pickerId }}-polygon-tools" style="gap:8px;display:none">
      <button type="button" class="btn btn-ghost btn-sm" data-polygon="undo">{{ __('تراجع عن آخر رأس') }}</button>
      <button type="button" class="btn btn-ghost btn-sm" data-polygon="clear">{{ __('مسح الرسم') }}</button>
      <span class="small muted" id="{{ $pickerId }}-polygon-info">{{ __('انقر على الخريطة لإضافة رؤوس المضلع (٣ رؤوس على الأقل).') }}</span>
      <span class="small muted" id="{{ $pickerId }}-draw-hint" style="display:none">{{ __('اسحب على الخريطة لتتبّع حدود الموقع بدقة، ثم ارفع إصبعك لإغلاق الشكل.') }}</span>
    </div>
  </div>
</div>

@push('scripts')
  <script>
    (function () {
      var el = document.getElementById(@json($pickerId));
      if (!el || !window.L) return;

      var latInput = document.querySelector('input[name="latitude"]');
      var lngInput = document.querySelector('input[name="longitude"]');
      var radiusInput = document.querySelector('input[name="geofence_radius_m"]');
      var typeInput = document.getElementById(@json($pickerId.'-type'));
      var polygonInput = document.getElementById(@json($pickerId.'-polygon'));
      var tools = document.getElementById(@json($pickerId.'-polygon-tools'));
      var info = document.getElementById(@json($pickerId.'-polygon-info'));
      var drawHint = document.getElementById(@json($pickerId.'-draw-hint'));
      var locateBtn = document.getElementById(@json($pickerId.'-locate'));
      var radiusField = radiusInput ? radiusInput.closest('.field') : null;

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

      var polygonLayer = null;
      var vertexLayer = L.layerGroup().addTo(map);
      var points = [];

      try {
        points = JSON.parse(polygonInput && polygonInput.value ? polygonInput.value : '[]') || [];
      } catch (e) { points = []; }

      map.setView([lat, lng], 15);

      function isPolygonMode() {
        return typeInput && (typeInput.value === 'polygon' || typeInput.value === 'drawn');
      }

      function isFreehandMode() {
        return typeInput && typeInput.value === 'drawn';
      }

      function pointGap(a, b) {
        return map.distance(L.latLng(a[0], a[1]), L.latLng(b[0], b[1]));
      }

      // Douglas–Peucker keeps the traced outline recognisable with far fewer vertices.
      function simplifyPath(list, tolerance) {
        if (list.length < 3) return list;

        var sqTol = tolerance * tolerance;

        function sqSegDist(p, a, b) {
          var x = a[0], y = a[1], dx = b[0] - x, dy = b[1] - y;
          if (dx !== 0 || dy !== 0) {
            var t = ((p[0] - x) * dx + (p[1] - y) * dy) / (dx * dx + dy * dy);
            if (t > 1) { x = b[0]; y = b[1]; } else if (t > 0) { x += dx * t; y += dy * t; }
          }
          dx = p[0] - x; dy = p[1] - y;
          return dx * dx + dy * dy;
        }

        function walk(first, last, out) {
          var index = -1, maxDist = sqTol;
          for (var i = first + 1; i < last; i++) {
            var d = sqSegDist(list[i], list[first], list[last]);
            if (d > maxDist) { maxDist = d; index = i; }
          }
          if (index > -1) {
            walk(first, index, out);
            out.push(list[index]);
            walk(index, last, out);
          }
        }

        var out = [list[0]];
        walk(0, list.length - 1, out);
        out.push(list[list.length - 1]);
        return out;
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
            radius: 5, color: '#6B1FBF', weight: 2, fillColor: '#fff', fillOpacity: 1
          }).addTo(vertexLayer);
        });

        var latlngs = points.map(function (p) { return [p[0], p[1]]; });
        if (points.length >= 3) {
          polygonLayer = L.polygon(latlngs, {
            color: '#6B1FBF', weight: 2, fillColor: '#6B1FBF', fillOpacity: 0.15
          }).addTo(map);
        } else {
          polygonLayer = L.polyline(latlngs, { color: '#6B1FBF', weight: 2, dashArray: '6 6' }).addTo(map);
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
        var freehand = isFreehandMode();

        if (tools) tools.style.display = polygon ? 'flex' : 'none';
        if (drawHint) drawHint.style.display = freehand ? '' : 'none';
        if (radiusField) radiusField.style.display = polygon ? 'none' : '';
        marker.setOpacity(polygon ? 0 : 1);

        if (freehand) { map.dragging.disable(); } else { map.dragging.enable(); }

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
        }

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
      }

      map.on('click', function (event) {
        if (isFreehandMode()) return;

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
          var value = parseInt(radiusInput.value, 10) || 10;
          if (!isPolygonMode()) circle.setRadius(value);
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

      var drawing = false;
      var drawPath = [];

      function addDrawPoint(latlng) {
        var point = [latlng.lat, latlng.lng];
        if (drawPath.length && pointGap(drawPath[drawPath.length - 1], point) < 2.5) return;
        drawPath.push(point);

        if (polygonLayer) { map.removeLayer(polygonLayer); polygonLayer = null; }
        polygonLayer = L.polyline(drawPath.map(function (p) { return [p[0], p[1]]; }), {
          color: '#6B1FBF', weight: 3
        }).addTo(map);
      }

      el.addEventListener('pointerdown', function (event) {
        if (!isFreehandMode()) return;
        event.preventDefault();
        drawing = true;
        drawPath = [];
        addDrawPoint(map.mouseEventToLatLng(event));
      });

      el.addEventListener('pointermove', function (event) {
        if (!drawing || !isFreehandMode()) return;
        event.preventDefault();
        addDrawPoint(map.mouseEventToLatLng(event));
      });

      window.addEventListener('pointerup', function () {
        if (!drawing) return;
        drawing = false;

        if (drawPath.length >= 3) {
          points = simplifyPath(drawPath, 0.00002);
          if (points.length < 3) points = drawPath.slice();
          renderPolygon();
          if (points.length >= 3) map.fitBounds(points, { padding: [30, 30] });
        }

        drawPath = [];
      });

      document.querySelectorAll('[data-geofence-mode]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          if (!typeInput) return;
          typeInput.value = btn.dataset.geofenceMode;
          applyMode();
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
              map.setView(point, 17);
            }
            locateBtn.disabled = false;
          }, function () {
            locateBtn.disabled = false;
            alert(@json(__('تعذر الحصول على موقعك. تحقق من صلاحية الموقع في المتصفح.')));
          }, { enableHighAccuracy: true, timeout: 10000 });
        });
      }

      applyMode();
    })();
  </script>
@endpush
