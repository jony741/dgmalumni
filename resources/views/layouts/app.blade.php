<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'সুবর্ণজয়ন্তী উদযাপন')</title>
<meta name="description" content="@yield('description', 'দারোগারহাট আবুল কাশেম ইসলামিয়া আলিম মাদ্রাসার ৫০ বছর পূর্তি সুবর্ণজয়ন্তী উদযাপন ও প্রাক্তন শিক্ষার্থী মহামিলন — নিবন্ধন ও তথ্য')">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Amiri:wght@700&family=Hind+Siliguri:wght@400;600&family=Tiro+Bangla&display=swap" rel="stylesheet">
{{-- Bangla digits only (০-৯) from Noto Sans Bengali: Hind Siliguri draws ১ like ৯/৭ --}}
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;600&text=%E0%A7%A6%E0%A7%A7%E0%A7%A8%E0%A7%A9%E0%A7%AA%E0%A7%AB%E0%A7%AC%E0%A7%AD%E0%A7%AE%E0%A7%AF&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/css/style.css') }}?v={{ @filemtime(public_path('assets/css/style.css')) }}">
@include('partials.icons')
@stack('head')
</head>
<body class="@yield('body_class')" data-assets="{{ asset('assets') }}">

@yield('content')

@unless (request()->routeIs('home'))
  <div class="credit-bar">@include('partials.credit')</div>
@endunless

<script src="{{ asset('assets/js/main.js') }}?v={{ @filemtime(public_path('assets/js/main.js')) }}"></script>
@stack('scripts')
</body>
</html>
