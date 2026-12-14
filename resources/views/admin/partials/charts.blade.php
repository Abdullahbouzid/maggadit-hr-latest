<div class="split mb-16">
  <div class="card">
    <div class="card-head">
      <div>
        <div class="card-title">{{ __('الحضور خلال الأسبوع') }}</div>
        <div class="card-sub">{{ __('مقارنة الحاضرين والمتأخرين — 7 أيام') }}</div>
      </div>
      <div class="right">
        <div class="chart-legend">
          <span><i style="background:var(--brand-500)"></i>{{ __('حاضر') }}</span>
          <span><i style="background:var(--warning-500)"></i>{{ __('متأخر') }}</span>
        </div>
      </div>
    </div>
    <div class="card-body">
      <svg viewBox="0 0 760 250" width="100%" height="250" role="img" aria-label="{{ __('مخطط الحضور الأسبوعي') }}">
        <g stroke="#EFEDF3" stroke-width="1">
          <line x1="20" y1="200" x2="740" y2="200"/>
          <line x1="20" y1="157" x2="740" y2="157"/>
          <line x1="20" y1="115" x2="740" y2="115"/>
          <line x1="20" y1="72" x2="740" y2="72"/>
          <line x1="20" y1="30" x2="740" y2="30"/>
        </g>
        <g font-family="Inter" font-size="10" fill="#ADA9B6" text-anchor="end">
          <text x="740" y="204">0</text>
          <text x="740" y="161">{{ (int) round($weeklyMax * 0.25) }}</text>
          <text x="740" y="119">{{ (int) round($weeklyMax * 0.5) }}</text>
          <text x="740" y="76">{{ (int) round($weeklyMax * 0.75) }}</text>
          <text x="740" y="34">{{ $weeklyMax }}</text>
        </g>
        <g>
          @foreach ($weekly as $index => $day)
            @php
              $x = 60 + ($index * 98);
              $presentHeight = $day['present'] > 0 ? max(6, (int) round($day['present'] / $weeklyMax * 158)) : 6;
              $lateHeight = $day['late'] > 0 ? max(4, (int) round($day['late'] / $weeklyMax * 60)) : 4;
            @endphp
            <rect x="{{ $x }}" y="{{ 200 - $presentHeight }}" width="22" height="{{ $presentHeight }}" rx="4"
                  fill="{{ $day['present'] > 0 ? '#8A6BAE' : '#EFEDF3' }}"/>
            <rect x="{{ $x + 26 }}" y="{{ 200 - $lateHeight }}" width="22" height="{{ $lateHeight }}" rx="4" fill="#D98A0B"/>
          @endforeach
        </g>
        <g font-family="Tajawal" font-size="11.5" fill="#6E6A78" text-anchor="middle">
          @foreach ($weekly as $index => $day)
            <text x="{{ 84 + ($index * 98) }}" y="222">{{ $day['label'] }}</text>
          @endforeach
        </g>
        <g>
          <rect x="60" y="238" width="8" height="8" rx="2" fill="#8A6BAE"/>
          <text x="74" y="246" font-family="Tajawal" font-size="10" fill="#8C8896">
            {{ __('المعدل اليومي') }} {{ (int) round(collect($weekly)->avg('present')) }} {{ __('موظف') }}
          </text>
        </g>
      </svg>
    </div>
  </div>

  <div class="card">
    <div class="card-head">
      <div class="card-title">{{ __('توزيع حالة اليوم') }}</div>
      <div class="right"><span class="badge b-neutral no-dot">{{ __('مباشر') }}</span></div>
    </div>
    <div class="card-body">
      <div style="display:flex;justify-content:center;padding:6px 0 14px">
        <svg width="200" height="200" viewBox="0 0 120 120">
          <circle cx="60" cy="60" r="54" fill="none" stroke="#F1EFF5" stroke-width="16"/>
          <g transform="rotate(-90 60 60)" fill="none" stroke-width="16" stroke-linecap="butt">
            @foreach ($donut as $slice)
              @if ($slice['length'] > 0)
                <circle cx="60" cy="60" r="54" stroke="{{ $slice['color'] }}"
                        stroke-dasharray="{{ $slice['length'] }} 339.3"
                        stroke-dashoffset="{{ $slice['offset'] }}"/>
              @endif
            @endforeach
          </g>
          <text x="60" y="58" text-anchor="middle" font-family="Inter" font-size="21" font-weight="700" fill="#221F29">{{ $attendanceRate }}%</text>
          <text x="60" y="74" text-anchor="middle" font-family="Tajawal" font-size="9" fill="#8C8896">{{ __('نسبة الحضور') }}</text>
        </svg>
      </div>
      <div class="kpi-list">
        @foreach ($donut as $slice)
          <div class="kpi-row">
            <i class="tag-dot" style="background:{{ $slice['color'] }}"></i>
            <span class="k-label">{{ $slice['label'] }}</span>
            <span class="k-val">{{ $slice['value'] }}</span>
          </div>
        @endforeach
      </div>
    </div>
  </div>
</div>
