@php
  $pickerId = 'picker-'.uniqid();
  $initialLat = old('latitude', $location?->latitude ?? 32.8872);
  $initialLng = old('longitude', $location?->longitude ?? 13.1913);
  $initialRadius = old('geofence_radius_m', $location?->geofence_radius_m ?? config('hr.attendance.default_geofence_radius_m', 100));
  $tileProviders = config('hr.map.tiles');
@endphp

<link rel="stylesheet" href="{{ asset('ui/vendor/leaflet/leaflet.css') }}">
<script src="{{ asset('ui/vendor/leaflet/leaflet.js') }}"></script>
<script src="{{ asset('ui/assets/map-tiles.js') }}"></script>

<div class="card mt-16" id="{{ $pickerId }}-card">
  <div class="card-head">
    <div>
      <div class="card-title">{{ __('النطاق الجغرافي') }}</div>
      <div class="card-sub">{{ __('اسحب العلامة إلى مركز الموقع، ثم اضبط نطاق السماح. الدائرة هي ما يُطبَّق على كل بصمة.') }}</div>
    </div>
    <div class="right">
      <button type="button" class="btn btn-ghost btn-sm" id="{{ $pickerId }}-locate">
        <svg class="i i-sm"><use href="{{ asset('ui/assets/icons.svg') }}#i-crosshair"></use></svg> {{ __('استخدم موقعي الحالي') }}
      </button>
    </div>
  </div>
  <div class="card-body tight">
    <div class="picker-shell">
      <div id="{{ $pickerId }}" style="height:400px;border-radius:12px;z-index:0;overflow:hidden"></div>
      <div class="picker-panel">
        <div class="picker-row">
          <span class="small muted">{{ __('نطاق السماح') }}</span>
          <strong class="mono" id="{{ $pickerId }}-radius-label">{{ (int) $initialRadius }} {{ __('م') }}</strong>
        </div>
        <input type="range" min="5" max="1000" step="5" value="{{ (int) $initialRadius }}" id="{{ $pickerId }}-range" class="picker-range">
        <div class="picker-row small muted">
          <span>{{ __('المساحة') }}</span>
          <span class="mono" id="{{ $pickerId }}-area">—</span>
        </div>
        <div class="picker-row small muted">
          <span>{{ __('المركز') }}</span>
          <span class="mono" id="{{ $pickerId }}-coords">—</span>
        </div>
      </div>
    </div>
    <div class="row wrap mt-10" style="gap:8px">
      <button type="button" class="btn btn-ghost btn-sm" data-radius-preset="50">50 {{ __('م') }}</button>
      <button type="button" class="btn btn-ghost btn-sm" data-radius-preset="100">100 {{ __('م') }}</button>
      <button type="button" class="btn btn-ghost btn-sm" data-radius-preset="200">200 {{ __('م') }}</button>
      <button type="button" class="btn btn-ghost btn-sm" data-radius-preset="500">500 {{ __('م') }}</button>
      <span class="small muted" data-picker-note></span>
    </div>
  </div>
</div>

@push('scripts')
  <script>
    (function () {
      var el = document.getElementById(@json($pickerId));
      if (!el) return;

      var latInput = document.querySelector('input[name="latitude"]');
      var lngInput = document.querySelector('input[name="longitude"]');
      var radiusInput = document.querySelector('input[name="geofence_radius_m"]');
      var range = document.getElementById(@json($pickerId.'-range'));
      var radiusLabel = document.getElementById(@json($pickerId.'-radius-label'));
      var areaEl = document.getElementById(@json($pickerId.'-area'));
      var coordsEl = document.getElementById(@json($pickerId.'-coords'));
      var locateBtn = document.getElementById(@json($pickerId.'-locate'));
      var note = document.querySelector('[data-picker-note]');
      var providers = @json($tileProviders);

      if (!window.L || !el.clientHeight) {
        el.innerHTML = '<div style="display:grid;place-items:center;height:100%;padding:18px;text-align:center;font-size:12px;color:#6b6874">' +
          @json(__('تعذّر تحميل مكتبة الخريطة. يمكنك إدخال الإحداثيات والنطاق يدوياً في الحقول أعلاه.')) + '</div>';
        syncPanel();
        return;
      }

      var lat = parseFloat(latInput && latInput.value) || {{ (float) $initialLat }};
      var lng = parseFloat(lngInput && lngInput.value) || {{ (float) $initialLng }};
      var radius = parseInt(radiusInput && radiusInput.value, 10) || {{ (int) $initialRadius }};

      var map = L.map(el, { scrollWheelZoom: true, zoomControl: true }).setView([lat, lng], 16);
      window.MaggaditMap.attachTiles(map, { el: el, providers: providers });

      var marker = L.marker([lat, lng], { draggable: true }).addTo(map);
      var circle = L.circle([lat, lng], {
        radius: radius,
        color: '#6A4E8D',
        weight: 2,
        fillColor: '#6A4E8D',
        fillOpacity: 0.14
      }).addTo(map);

      function areaLabel() {
        var sqm = Math.PI * radius * radius;
        return sqm >= 100000
          ? (sqm / 1000000).toFixed(2) + ' ' + @json(__('كم²'))
          : Math.round(sqm).toLocaleString('en-US') + ' ' + @json(__('م²'));
      }

      function syncPanel() {
        if (radiusInput) radiusInput.value = radius;
        if (range) range.value = radius;
        if (radiusLabel) radiusLabel.textContent = radius + ' ' + @json(__('م'));
        if (areaEl) areaEl.textContent = areaLabel();
        if (coordsEl) coordsEl.textContent = lat.toFixed(6) + ', ' + lng.toFixed(6);
      }

      function place(nextLat, nextLng, zoom) {
        lat = nextLat;
        lng = nextLng;
        marker.setLatLng([lat, lng]);
        circle.setLatLng([lat, lng]);
        if (latInput) latInput.value = lat.toFixed(7);
        if (lngInput) lngInput.value = lng.toFixed(7);
        syncPanel();
        if (zoom) map.setView([lat, lng], zoom);
      }

      function setRadius(nextRadius) {
        radius = Math.max(5, Math.min(5000, Math.round(nextRadius)));
        circle.setRadius(radius);
        syncPanel();
      }

      marker.on('drag end', function (event) {
        var point = event.target.getLatLng();
        place(point.lat, point.lng);
        if (note) note.textContent = @json(__('تم تحديث المركز — احفظ الموقع لتثبيت التغيير.'));
      });

      map.on('click', function (event) { place(event.latlng.lat, event.latlng.lng); });

      if (range) {
        range.addEventListener('input', function () { setRadius(parseInt(range.value, 10) || radius); });
      }

      if (radiusInput) {
        radiusInput.addEventListener('change', function () {
          var value = parseInt(radiusInput.value, 10);
          if (!isNaN(value)) setRadius(value);
        });
      }

      document.querySelectorAll('[data-radius-preset]').forEach(function (button) {
        button.addEventListener('click', function () {
          setRadius(parseInt(button.dataset.radiusPreset, 10));
          map.fitBounds(circle.getBounds(), { padding: [30, 30] });
        });
      });

      if (locateBtn) {
        locateBtn.addEventListener('click', function () {
          if (!navigator.geolocation) {
            if (note) note.textContent = @json(__('المتصفح لا يدعم تحديد الموقع.'));
            return;
          }

          locateBtn.disabled = true;
          navigator.geolocation.getCurrentPosition(function (position) {
            place(position.coords.latitude, position.coords.longitude, 17);
            if (note) note.textContent = @json(str_replace('__ACC__', '__ACC__', __('تم استخدام موقعك الحالي بدقة ±:accuracy م'))).replace(':accuracy', Math.round(position.coords.accuracy));
            locateBtn.disabled = false;
          }, function () {
            if (note) note.textContent = @json(__('تعذّر الوصول إلى موقعك. اسمح بالوصول ثم أعد المحاولة.'));
            locateBtn.disabled = false;
          }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
        });
      }

      map.fitBounds(circle.getBounds(), { padding: [30, 30] });
      syncPanel();
    })();
  </script>
@endpush
