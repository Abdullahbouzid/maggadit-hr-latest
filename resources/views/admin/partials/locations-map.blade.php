@php
  $totalEmployees = $totalEmployees ?? (int) $locations->sum('employees_count');
  $pinTones = ['', 'green', 'amber', 'blue', 'green'];

  $lats = $locations->pluck('latitude')->filter()->map(fn ($v) => (float) $v);
  $lngs = $locations->pluck('longitude')->filter()->map(fn ($v) => (float) $v);
  $minLat = $lats->min() ?? 0;
  $maxLat = $lats->max() ?? 0;
  $minLng = $lngs->min() ?? 0;
  $maxLng = $lngs->max() ?? 0;
  $fallback = [[28, 34], [60, 22], [72, 58], [44, 74], [18, 62]];
@endphp

<div class="card">
  <div class="card-head">
    <div>
      <div class="card-title">{{ __('خريطة مواقع العمل') }}</div>
      <div class="card-sub">{{ $locations->count() }} {{ __('مواقع نشطة ·') }} {{ $totalEmployees }} {{ __('موظف · النطاق يُطبَّق على الخادم') }}</div>
    </div>
    <div class="right">
      @if ($showManageLink ?? false)
        <a href="{{ route('admin.locations.index') }}" class="btn btn-ghost btn-sm">
          {{ __('عرض الكل') }} <svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-arrow-left"></use></svg>
        </a>
      @endif
    </div>
  </div>
  <div class="card-body tight">
    <div class="map-canvas" style="min-height:{{ $mapHeight ?? 330 }}px">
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
        <text x="700" y="255" text-anchor="middle" font-family="Tajawal" font-size="10" fill="#8FA9BA">{{ __('بحيرة') }}</text>
      </svg>

      @foreach ($locations as $index => $location)
        @php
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
        @endphp
        <div class="geofence" style="width:{{ $ring }}px;height:{{ $ring }}px;left:{{ round($left, 1) }}%;top:{{ round($top, 1) }}%"></div>
        <div class="map-pin" style="left:{{ round($left, 1) }}%;top:{{ round($top, 1) }}%">
          <div class="pin {{ $tone }}"><svg class="i"><use href="{{ asset('ui/assets/icons.svg') }}#i-building"></use></svg></div>
          <div class="pin-label">{{ $location->name_ar }} · {{ $location->geofence_radius_m }}{{ __('م') }}</div>
        </div>
      @endforeach

      <div class="map-legend">
        <span><i style="background:#8A6BAE"></i>{{ __('مقر رئيسي') }}</span>
        <span><i style="background:#17A06D"></i>{{ __('فرع') }}</span>
        <span><i style="background:#D98A0B"></i>{{ __('مخزن / نقطة بيع') }}</span>
      </div>
      <div class="map-tools">
        <button type="button"><svg class="i i-sm"><use href="{{ asset('ui/assets/icons.svg') }}#i-plus"></use></svg></button>
        <button type="button"><svg class="i i-sm"><use href="{{ asset('ui/assets/icons.svg') }}#i-minus"></use></svg></button>
        <button type="button"><svg class="i i-sm"><use href="{{ asset('ui/assets/icons.svg') }}#i-navigation"></use></svg></button>
      </div>
    </div>
  </div>
</div>
