<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title') — {{ config('app.name') }}</title>
  <style>
    :root {
      --ink-900: #221F29;
      --ink-700: #3F3C47;
      --ink-500: #6E6A78;
      --ink-200: #D3D0DA;
      --brand-600: #6A4E8D;
      --brand-50: #F8F5FC;
      --plate: #494C53;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      background: var(--brand-50);
      color: var(--ink-900);
      font-family: "Tajawal", "Segoe UI", system-ui, -apple-system, sans-serif;
      line-height: 1.85;
    }
    header {
      background: var(--plate);
      color: #fff;
      padding: 28px 20px;
      display: flex;
      align-items: center;
      gap: 14px;
      justify-content: center;
      flex-direction: column;
      text-align: center;
    }
    header img { width: 64px; height: 64px; }
    header .name { font-size: 22px; font-weight: 700; letter-spacing: .3px; }
    header .sub { font-size: 13px; opacity: .78; }
    main { max-width: 880px; margin: 0 auto; padding: 32px 20px 64px; }
    .card {
      background: #fff;
      border: 1px solid var(--ink-200);
      border-radius: 18px;
      padding: 28px 26px;
      box-shadow: 0 10px 30px rgba(34, 31, 41, .06);
    }
    h1 { font-size: 26px; margin: 0 0 6px; }
    h2 { font-size: 18px; margin: 28px 0 8px; color: var(--brand-600); }
    p, li { color: var(--ink-700); font-size: 15px; }
    ul { padding-inline-start: 22px; margin: 8px 0; }
    .muted { color: var(--ink-500); font-size: 13px; }
    .divider { height: 1px; background: var(--ink-200); margin: 28px 0; }
    .en { direction: ltr; text-align: left; }
    .en h2 { color: var(--ink-700); }
    a { color: var(--brand-600); }
    .pill {
      display: inline-block;
      background: var(--brand-50);
      border: 1px solid var(--ink-200);
      border-radius: 999px;
      padding: 2px 12px;
      font-size: 12px;
      color: var(--ink-500);
    }
    footer { text-align: center; padding: 0 20px 40px; }
    footer a { margin: 0 10px; font-size: 13px; }
  </style>
</head>
<body>
  <header>
    <img src="{{ asset('ui/assets/logo-mark-white.png') }}" alt="{{ config('app.name') }}">
    <div class="name">{{ config('app.name') }}</div>
    <div class="sub">@yield('subtitle')</div>
  </header>
  <main>
    <div class="card">
      @yield('content')
    </div>
  </main>
  <footer>
    <a href="{{ route('legal.privacy') }}">سياسة الخصوصية · Privacy</a>
    <a href="{{ route('legal.support') }}">الدعم · Support</a>
    <a href="{{ route('admin.login') }}">لوحة التحكم</a>
  </footer>
</body>
</html>
