{{-- Themed error page. Standalone: no session, CSRF or database needed, so it works for any error. --}}
@php $codeBn = \App\Support\Bangla::number((int) $__env->yieldContent('code')); @endphp
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>@yield('title') — সুবর্ণজয়ন্তী উদযাপন</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Amiri:wght@700&family=Hind+Siliguri:wght@400;600&family=Tiro+Bangla&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
@include('partials.icons')
</head>
<body>
@include('partials.form-header')

<main class="form-page pattern error-page">
  <div class="error-wrap">
    <div class="error-emblem" aria-hidden="true">
      <svg viewBox="-60 -60 120 120">
        <rect class="draw" x="-40" y="-40" width="80" height="80"/>
        <rect class="draw" x="-40" y="-40" width="80" height="80" transform="rotate(45)" style="animation-delay:.25s"/>
        <circle class="draw" r="30" style="animation-delay:.5s"/>
      </svg>
      <b class="gold-text">{{ $codeBn }}</b>
    </div>
    <div class="kicker" style="justify-content:center">ত্রুটি {{ $codeBn }}</div>
    <h1>@yield('title')</h1>
    <p class="lead">@yield('message')</p>
    <div class="cta" style="justify-content:center">
      @hasSection('actions')
        @yield('actions')
      @else
        <a class="btn btn-gold" href="{{ route('home') }}">মূল পাতায় ফিরুন →</a>
        <button class="btn btn-ghost" type="button" onclick="history.length > 1 ? history.back() : location.assign('{{ route('home') }}')">← আগের পাতা</button>
      @endif
    </div>
    <p class="note">সাহায্যের প্রয়োজনে হোয়াটসঅ্যাপে যোগাযোগ করুন: <a href="https://wa.me/8801820193313">০১৮২০১৯৩৩১৩</a></p>
  </div>
</main>

<div class="credit-bar">@include('partials.credit')</div>
</body>
</html>
