@extends('layouts.app')

@section('title', 'সুবর্ণজয়ন্তী উদযাপন')
@section('body_class', 'loading home')

@section('content')

<div class="loader" aria-hidden="true">
  <div>
    <svg viewBox="-60 -60 120 120">
      <rect class="draw" x="-36" y="-36" width="72" height="72"/>
      <rect class="draw" x="-36" y="-36" width="72" height="72" transform="rotate(45)" style="animation-delay:.25s"/>
      <circle class="draw" r="24" style="animation-delay:.5s"/>
      <text class="num" y="10" text-anchor="middle" font-family="Tiro Bangla,serif" font-size="28" fill="#f6dc96">৫০</text>
    </svg>
    <p>بِسْمِ اللَّهِ</p>
  </div>
</div>
<div class="progress"></div>

<header class="nav">
  <div class="wrap">
    <a class="brand" href="#top">
      @include('partials.brand')
    </a>
    <button class="menu-btn" aria-label="মেনু" aria-expanded="false" aria-controls="links">☰</button>
    <nav class="links" id="links">
      <a href="#founder">প্রতিষ্ঠাতা</a>
      <a href="#journey">পথচলা</a>
      <a href="#gallery">গ্যালারি</a>
      <a href="#program">যা থাকছে</a>
      <a href="#join">আয়োজনে যুক্ত হোন</a>
      <a href="#contact">যোগাযোগ</a>
      <a href="{{ route('alumni.login') }}">লগইন</a>
      <a class="btn btn-gold" href="{{ route('register') }}">নিবন্ধন করুন</a>
    </nav>
  </div>
</header>

<main id="top">
<!-- HERO -->
<section class="hero">
  <div class="slides" aria-hidden="true">
    <img class="on" src="{{ asset('assets/images/real/campus-building.jpg') }}" alt="">
    <img src="{{ asset('assets/images/real/masjid-sky.jpg') }}" alt="" loading="lazy">
    <img src="{{ asset('assets/images/real/campus-gathering.jpg') }}" alt="" loading="lazy">
    <img src="{{ asset('assets/images/real/masjid-minaret.jpg') }}" alt="" loading="lazy">
    <img src="{{ asset('assets/images/real/campus-front-3.jpg') }}" alt="" loading="lazy">
  </div>
  <canvas id="sparks" aria-hidden="true"></canvas>
  <div class="wrap">
    <div>
      <div class="bismillah reveal">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
      <div class="inst reveal d1">দারোগারহাট আবুল কাশেম ইসলামিয়া আলিম মাদ্রাসা</div>
      <h1><span class="w gold-text">সুবর্ণজয়ন্তী</span> <span class="w">উদযাপন</span></h1>
      <div class="years reveal d2"><i></i>১৯৭৩ থেকে — ৫০ বছরের আলোকিত পথচলা<i></i></div>
      <p class="lead reveal d2">সকল সহপাঠী, ছোট-বড় ভাই ও প্রিয় শিক্ষকদের সাথে আবার এক ছাদের নিচে মিলিত হওয়ার সুবর্ণ সুযোগ। সুবর্ণজয়ন্তীর এই মিলনমেলায় আমরা আসছি — আপনিও আসুন।</p>
      <div class="date-chip reveal d3"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>সম্ভাব্য সময়: জানুয়ারি ২০২৭-এর শেষ সপ্তাহ</div>
      <div id="countdown" class="countdown reveal d3" aria-label="অনুষ্ঠান শুরু হতে আনুমানিক বাকি"></div>
      <p class="note">চূড়ান্ত তারিখ ঘোষণার পর কাউন্টডাউন হালনাগাদ হবে</p>
      <div class="cta reveal d3">
        <a class="btn btn-gold" href="{{ route('register') }}">প্রাক্তন শিক্ষার্থী নিবন্ধন →</a>
        <a class="btn btn-ghost" href="#gallery">স্মৃতির অ্যালবাম</a>
      </div>
    </div>
    <div class="emblem reveal zoom d2" aria-hidden="true">
      <svg viewBox="0 0 400 400">
        <defs>
          <linearGradient id="eg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f8e2a2"/><stop offset="1" stop-color="#c79232"/></linearGradient>
          <radialGradient id="eh" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#f6dc96" stop-opacity=".45"/><stop offset="1" stop-color="#f6dc96" stop-opacity="0"/></radialGradient>
        </defs>
        <circle class="e-halo" cx="200" cy="200" r="200" fill="url(#eh)"/>
        <g class="spin-r"><circle cx="200" cy="200" r="182" fill="none" stroke="#d9ad55" stroke-opacity=".55" stroke-width="3" stroke-dasharray="2 12"/></g>
        <g class="spin"><g transform="translate(200 200)" fill="none" stroke="url(#eg)" stroke-width="1.6"><rect class="e-draw" x="-140" y="-140" width="280" height="280" transform="rotate(22.5)"/><rect class="e-draw" x="-140" y="-140" width="280" height="280" transform="rotate(67.5)" style="animation-delay:.6s"/></g></g>
        <g transform="translate(200 200)">
          <g class="e-star" fill="url(#eg)"><rect x="-108" y="-108" width="216" height="216"/><rect x="-108" y="-108" width="216" height="216" transform="rotate(45)"/></g>
          <circle class="e-ring" r="92" fill="#0b3a2d" stroke="#f6dc96" stroke-width="3"/>
          <text class="e-num" y="26" text-anchor="middle" font-family="Tiro Bangla, serif" font-size="96" fill="#f6dc96">৫০</text>
          <text class="e-num" style="animation-delay:1.9s" y="62" text-anchor="middle" font-family="Hind Siliguri, sans-serif" font-size="22" font-weight="600" fill="#d9ad55">বছর</text>
        </g>
      </svg>
    </div>
  </div>
  <div class="dots" role="group" aria-label="ছবি বদলান"></div>
  <div class="scroll-hint">নিচে দেখুন<i></i></div>
</section>

<div style="overflow:hidden;padding:18px 0;margin:-18px 0 -18px"><div class="ribbon" aria-hidden="true"><div class="track">
  <span>প্রাক্তনদের মহামিলন</span><span>প্রিয় শিক্ষকদের সংবর্ধনা</span><span>সাংস্কৃতিক অনুষ্ঠান</span><span>স্মারক টি-শার্ট ও উপহার</span><span>গ্রুপ ফটোসেশন</span><span>স্মরণিকা প্রকাশ</span><span>দোয়া ও প্রীতিভোজ</span>
  <span>প্রাক্তনদের মহামিলন</span><span>প্রিয় শিক্ষকদের সংবর্ধনা</span><span>সাংস্কৃতিক অনুষ্ঠান</span><span>স্মারক টি-শার্ট ও উপহার</span><span>গ্রুপ ফটোসেশন</span><span>স্মরণিকা প্রকাশ</span><span>দোয়া ও প্রীতিভোজ</span>
</div></div></div>

<section class="stats">
  <div class="stat reveal"><b class="gold-text" data-count="50">০</b><span>বছরের পথচলা</span></div>
  <div class="stat reveal d1"><b class="gold-text" data-count="1973" data-from="1900">১৯০০</b><span>প্রতিষ্ঠার সাল</span></div>
  <div class="stat reveal d2"><b class="gold-text" data-count="11">০</b><span>সদস্যের আহ্বায়ক কমিটি</span></div>
  <div class="stat reveal d3"><b class="gold-text">অগণিত</b><span>প্রাক্তন শিক্ষার্থী, এক পরিবার</span></div>
</section>

<!-- FOUNDER -->
<section class="band pattern" id="founder">
  <div class="wrap two">
    <div class="reveal zoom">
      <div class="arch">
        <img src="{{ asset('assets/images/real/founder.png') }}" alt="প্রতিষ্ঠাতা আলহাজ্ব এম. এ. কাশেম" loading="lazy">
        <span class="sheen" aria-hidden="true"></span>
        <div class="plaque">আলহাজ্ব এম. এ. কাশেম</div>
      </div>
    </div>
    <div class="reveal d1">
      <div class="kicker">আমাদের প্রতিষ্ঠাতা</div>
      <h2>একজন স্বপ্নদ্রষ্টার <span class="gold-text">আলোকিত উত্তরাধিকার</span></h2>
      <p class="lead" style="margin-top:18px">১৯৭৩ সালে সম্মানিত প্রতিষ্ঠাতা আলহাজ্ব এম. এ. কাশেম সাহেবের হাতে যে প্রদীপ জ্বলেছিল, পঞ্চাশ বছর ধরে তা এলাকার হাজারো শিক্ষার্থীর জীবনে জ্ঞান, আদব ও ঈমানের আলো ছড়িয়েছে। আজ সেই প্রতিষ্ঠানের শিক্ষার্থীরা দেশে-বিদেশে ব্যবসা, চাকরি ও নানা পেশায় সফলভাবে প্রতিষ্ঠিত।</p>
      <ul class="roles" data-stagger>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c3 2.5 9 2.5 12 0v-5M22 9v6"/></svg><span><b>সদস্য ও সাবেক চেয়ারম্যান, বোর্ড অব ট্রাস্টিজ</b><a href="https://www.northsouth.edu/about/bot/" target="_blank" rel="noopener">নর্থ সাউথ ইউনিভার্সিটি ↗</a></span></li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c3 2.5 9 2.5 12 0v-5M22 9v6"/></svg><span><b>প্রতিষ্ঠাতা আজীবন সদস্য</b>এনএসইউ ট্রাস্ট (নর্থ সাউথ ইউনিভার্সিটি)</span></li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 10l9-6 9 6M5 10v9M19 10v9M9 10v9M15 10v9M3 21h18"/></svg><span><b>চেয়ারম্যান</b>সাউথইস্ট ব্যাংক পিএলসি</span></li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="1"/><path d="M8 7h2M14 7h2M8 11h2M14 11h2M8 15h2M14 15h2M10 21v-3h4v3"/></svg><span><b>চেয়ারম্যান</b>রোজ কর্নার (প্রা.) লিমিটেড</span></li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 12l4-4 4 2 3-2 7 5-6 5-4-3-3 2-5-5z"/><path d="M11 10l3 3"/></svg><span><b>সাবেক সভাপতি</b>ফেডারেশন অব বাংলাদেশ চেম্বার্স অব কমার্স অ্যান্ড ইন্ডাস্ট্রি (এফবিসিসিআই)</span></li>
        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3l9 5H3z"/><path d="M5 10v7M9.5 10v7M14.5 10v7M19 10v7M3 20h18"/></svg><span><b>সাবেক চেয়ারম্যান</b>অ্যাসোসিয়েশন অব প্রাইভেট ইউনিভার্সিটিজ অব বাংলাদেশ (এপিইউবি)</span></li>
      </ul>
      {{-- Hidden on request: photos with the President are not to be published.
      <div class="pair">
        <figure class="full"><img src="{{ asset('assets/images/real/founder-president-3.jpg') }}" alt="মহামান্য রাষ্ট্রপতির সাথে প্রতিষ্ঠাতা" loading="lazy"><figcaption>মহামান্য রাষ্ট্রপতির সাথে সৌজন্য সাক্ষাৎ</figcaption></figure>
        <figure><img src="{{ asset('assets/images/real/founder-president-1.jpg') }}" alt="রাষ্ট্রপতির সাথে প্রতিষ্ঠাতা" loading="lazy"><figcaption>মহামান্য রাষ্ট্রপতির সাথে প্রতিষ্ঠাতা</figcaption></figure>
        <figure><img src="{{ asset('assets/images/real/founder-president-2.jpg') }}" alt="বঙ্গভবনে প্রতিষ্ঠাতা" loading="lazy"><figcaption>বঙ্গভবনে সৌজন্য সাক্ষাৎ</figcaption></figure>
      </div>
      --}}
    </div>
  </div>
</section>

<!-- JOURNEY -->
<section class="band" id="journey">
  <div class="wrap">
    <div class="center reveal"><div class="kicker">৫০ বছরের পথচলা</div><h2>১৯৭৩ থেকে <span class="gold-text">সুবর্ণজয়ন্তী</span></h2></div>
    <div class="journey" data-in data-stagger>
      <div class="step reveal"><span class="yr">১৯৭৩</span><img src="{{ asset('assets/images/real/campus-front-1.jpg') }}" alt="মাদ্রাসার পুরোনো ভবন" loading="lazy"><h3>প্রতিষ্ঠা</h3><p>আলহাজ্ব এম. এ. কাশেম সাহেবের উদ্যোগে মাদ্রাসার যাত্রা শুরু।</p></div>
      <div class="step reveal d1"><span class="yr">বিকাশ</span><img src="{{ asset('assets/images/real/masjid-sky.jpg') }}" alt="মাদ্রাসা মসজিদ" loading="lazy"><h3>আলিম মাদ্রাসা ও মসজিদ</h3><p>আলিম স্তর পর্যন্ত শিক্ষা, সুদৃশ্য মসজিদ ও সুউচ্চ মিনার।</p></div>
      <div class="step reveal d2"><span class="yr">২০২৪</span><img src="{{ asset('assets/images/real/reunion-banner.jpg') }}" alt="২০২৪ সালের পুনর্মিলনী" loading="lazy"><h3>প্রাক্তনদের ঈদ পুনর্মিলনী</h3><p>সুবর্ণজয়ন্তী উপলক্ষে আলোচনা সভা ও রেজিস্ট্রেশন উৎসব।</p></div>
      <div class="step reveal d3"><span class="yr">২০২৭</span><img src="{{ asset('assets/images/real/campus-building.jpg') }}" alt="নতুন চারতলা ভবন" loading="lazy"><h3>সুবর্ণজয়ন্তী মহামিলন</h3><p>জানুয়ারির শেষ সপ্তাহে (সম্ভাব্য) ৫০ বছর পূর্তির মূল উদযাপন।</p></div>
    </div>
  </div>
</section>

<!-- CAMPUS -->
<section class="band pattern">
  <div class="wrap">
    <div class="reveal"><div class="kicker">আমাদের ক্যাম্পাস</div><h2>যেখানে কেটেছে <span class="gold-text">জীবনের সেরা দিনগুলো</span></h2></div>
    <div class="campus">
      <figure class="shot tall reveal" style="margin:0"><img data-speed="1" src="{{ asset('assets/images/real/campus-gathering.jpg') }}" alt="নতুন ভবনের সামনে প্রাক্তন শিক্ষার্থীরা" loading="lazy"><figcaption>নতুন চারতলা ভবন</figcaption></figure>
      <figure class="shot tall reveal d1" style="margin:0"><img data-speed="1.4" src="{{ asset('assets/images/real/masjid-minaret.jpg') }}" alt="মসজিদ ও মিনার" loading="lazy"><figcaption>মসজিদ ও মিনার</figcaption></figure>
    </div>
  </div>
</section>

<!-- GALLERY -->
<section class="band" id="gallery">
  <div class="wrap">
    <div class="head">
      <div class="reveal"><div class="kicker">ছবির গ্যালারি</div><h2>স্মৃতির <span class="gold-text">অ্যালবাম</span></h2></div>
      <div class="tabs reveal d1" role="group" aria-label="গ্যালারি ফিল্টার">
        <button class="tab" data-filter="all" aria-pressed="true">সব ছবি</button>
        <button class="tab" data-filter="campus" aria-pressed="false">মাদ্রাসা</button>
        <button class="tab" data-filter="masjid" aria-pressed="false">মসজিদ</button>
        <button class="tab" data-filter="reunion" aria-pressed="false">২০২৪ পুনর্মিলনী</button>
      </div>
    </div>
    <div class="grid" id="grid"></div>
  </div>
</section>

<!-- MEMORY WALL -->
<section aria-label="পুনর্মিলনীর মুহূর্ত" style="padding:20px 0 60px;overflow:hidden">
  <div class="center reveal" style="padding:0 16px"><div class="kicker">২০২৪ পুনর্মিলনীর মুহূর্ত</div><h2>আবার দেখা হবে, <span class="gold-text">ইন-শা-আল্লাহ</span></h2></div>
  <div class="wall">
    <div class="track" id="wall1"></div>
    <div class="track rev" id="wall2"></div>
  </div>
</section>

<!-- PROGRAM -->
<section class="band pattern" id="program">
  <div class="wrap">
    <div class="center reveal"><div class="kicker">প্রস্তাবিত আয়োজন</div><h2>যা থাকছে <span class="gold-text">সুবর্ণজয়ন্তীতে</span></h2><p class="lead" style="margin-top:14px">একটি দিন — যেখানে পুরোনো বন্ধুত্ব নতুন করে প্রাণ পাবে।</p></div>
    <div class="cards">
      <article class="card reveal"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="8" r="3.5"/><circle cx="17" cy="9" r="2.5"/><path d="M2 20c0-4 3-7 7-7s7 3 7 7M16 14c3 0 6 2 6 6"/></svg></div><h3>প্রাক্তনদের মহামিলন</h3><p>সব ব্যাচের সহপাঠী ও ছোট-বড় ভাইদের সাথে বহু বছর পর দেখা।</p></article>
      <article class="card reveal d1"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3l2.6 5.6 6 .7-4.5 4.1 1.2 6L12 16.4 6.7 19.4l1.2-6L3.4 9.3l6-.7z"/></svg></div><h3>শিক্ষক সংবর্ধনা</h3><p>প্রিয় ও প্রবীণ শিক্ষকমণ্ডলীর প্রতি কৃতজ্ঞতা ও সম্মাননা।</p></article>
      <article class="card hl reveal d2"><span class="tag">উপহার</span><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 3l-5 3 2 5 2-1v11h10V10l2 1 2-5-5-3c0 2-2 3-4 3S8 5 8 3z"/></svg></div><h3>স্মারক টি-শার্ট</h3><p>নিবন্ধনকারী প্রত্যেক প্রাক্তনের জন্য সুবর্ণজয়ন্তীর বিশেষ টি-শার্ট।</p></article>
      <article class="card hl reveal d3"><span class="tag">উপহার</span><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="8" width="18" height="13" rx="1"/><path d="M3 12h18M12 8v13M12 8c-2-4-6-4-6-1.5S10 8 12 8zm0 0c2-4 6-4 6-1.5S14 8 12 8z"/></svg></div><h3>স্মরণীয় উপহার</h3><p>দিনটিকে স্মরণীয় করে রাখার মতো বিশেষ স্মারক উপহার।</p></article>
      <article class="card reveal"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg></div><h3>সাংস্কৃতিক অনুষ্ঠান</h3><p>হামদ, নাত, কবিতা ও প্রাক্তনদের পরিবেশনায় মনোমুগ্ধকর আয়োজন।</p></article>
      <article class="card reveal d1"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg></div><h3>গ্রুপ ফটোসেশন</h3><p>ব্যাচভিত্তিক গ্রুপ ছবি — প্রিয় ক্যাম্পাসের সামনে।</p></article>
      <article class="card reveal d2"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 5h7a2 2 0 0 1 2 2v13a2 2 0 0 0-2-2H4zM20 5h-7v15a2 2 0 0 1 2-2h5z"/></svg></div><h3>স্মরণিকায় আপনার ছবি</h3><p>৫০ বছরের ইতিহাস, স্মৃতিচারণ ও প্রাক্তনদের ছবি নিয়ে বিশেষ স্মরণিকা।</p></article>
      <article class="card reveal d3"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 11c0-4 2-6 5-8 3 2 5 4 5 8v9H7zM4 20h16"/></svg></div><h3>দোয়া ও প্রীতিভোজ</h3><p>প্রতিষ্ঠাতা, শিক্ষক ও প্রতিষ্ঠানের জন্য দোয়া এবং সবাই মিলে প্রীতিভোজ।</p></article>
    </div>
  </div>
</section>

<!-- TEACHERS -->
<section class="band teachers">
  <div class="wrap reveal">
    <div class="kicker" style="justify-content:center">প্রিয় শিক্ষকমণ্ডলীর প্রতি</div>
    <blockquote>আপনাদের হাতেই আমাদের হাতেখড়ি, আপনাদের শাসনে-স্নেহেই আমাদের বেড়ে ওঠা। এই সুবর্ণজয়ন্তী <b>আপনাদের প্রতি আমাদের কৃতজ্ঞতার উৎসব।</b></blockquote>
  </div>
</section>

<!-- JOIN -->
<section class="band" id="join">
  <div class="wrap">
    <div class="invite reveal zoom">
      <div class="floaters" aria-hidden="true"><i style="--x:6%;--d:11s;--w:-1s;--s:.7"></i><i style="--x:18%;--d:14s;--w:-6s;--s:1"></i><i style="--x:31%;--d:10s;--w:-3s;--s:.55"></i><i style="--x:47%;--d:16s;--w:-9s;--s:.8"></i><i style="--x:62%;--d:12s;--w:-4s;--s:1.1"></i><i style="--x:74%;--d:15s;--w:-11s;--s:.6"></i><i style="--x:86%;--d:11s;--w:-7s;--s:.9"></i><i style="--x:95%;--d:13s;--w:-2s;--s:.65"></i></div>
      <div class="kicker" style="justify-content:center">আয়োজনে সরাসরি যুক্ত হওয়ার আমন্ত্রণ</div>
      <h2>এই আয়োজন <span class="gold-text">আমাদের নিজেদের</span></h2>
      <p>যেসব প্রাক্তন ভাই পরিকল্পনা, প্রস্তুতি ও বাস্তবায়নের কাজে সরাসরি সহযোগিতা করতে আগ্রহী ও সক্ষম, তাঁদেরকে আয়োজক টিমে যুক্ত হওয়ার আন্তরিক আমন্ত্রণ। এলাকায় থাকুন কিংবা একটু দূরে — সপ্তাহে কিছুটা সময় দিতে পারলেই আপনি এই টিমের অংশ।</p>
      <ul class="tasks" data-stagger><li>পরিকল্পনা ও সমন্বয় সভা</li><li>উপ-কমিটির দায়িত্ব</li><li>অনুষ্ঠানের দিন স্বেচ্ছাসেবা</li><li>ব্যাচের সহপাঠীদের যুক্ত করা</li><li>স্মরণিকার লেখা ও পুরোনো ছবি</li></ul>
      <div class="cta"><a class="btn btn-gold" href="{{ route('register') }}">এখনই নিবন্ধন করুন →</a><a class="btn btn-ghost" href="#contact">যোগাযোগ করুন</a><a class="btn btn-ghost" href="{{ route('photo-frame') }}">প্রোফাইল ছবিতে ফ্রেম দিন</a></div>
    </div>
  </div>
</section>

<!-- CONTACT -->
<section class="band pattern" id="contact">
  <div class="wrap">
    <div class="center reveal"><div class="kicker">যোগাযোগ</div><h2>যেকোনো প্রয়োজনে <span class="gold-text">কথা বলুন</span></h2></div>
    <div class="people" style="max-width:960px;margin-left:auto;margin-right:auto">
      <div class="person reveal"><div class="avatar">আ</div><h3>আবু সায়েম মাহমুদুল হাসান</h3><span>প্রভাষক (ইংরেজি)</span><a href="tel:+8801818547539">01818-547539</a></div>
      <div class="person reveal d1"><div class="avatar">ম</div><h3>মোঃ মনছুর আলম</h3><span>প্রভাষক (আরবি)</span><a href="tel:+8801837033466">01837-033466</a></div>
      <div class="person reveal d2"><div class="avatar">জি</div><h3>জিয়া উদ্দিন</h3><span>প্রাক্তন শিক্ষার্থী</span><a href="tel:+8801861910103">+880 1861-910103</a></div>
    </div>
  </div>
</section>
</main>

<footer>
  <div class="wrap foot">
    <div><h3>দারোগারহাট আবুল কাশেম ইসলামিয়া আলিম মাদ্রাসা</h3><p style="color:var(--muted)">প্রতিষ্ঠা ১৯৭৩ · ৫০ বছর পূর্তি সুবর্ণজয়ন্তী উদযাপন কমিটি ও প্রাক্তন ছাত্র পরিষদ</p></div>
    <div><h3>লিংক</h3><a href="#founder">প্রতিষ্ঠাতা</a><a href="#gallery">গ্যালারি</a><a href="#program">যা থাকছে</a><a href="{{ route('register') }}">নিবন্ধন</a><a href="{{ route('photo-frame') }}">প্রোফাইল ছবির ফ্রেম</a></div>
    <div><h3>হোয়াটসঅ্যাপ</h3><a href="https://wa.me/8801820193313">০১৮২০১৯৩৩১৩</a></div>
  </div>
  <div class="copy">© <span id="year"></span> সুবর্ণজয়ন্তী উদযাপন কমিটি
    @include('partials.credit')
  </div>
</footer>

<div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="ছবি">
  <button class="lb-btn lb-close" aria-label="বন্ধ করুন">✕</button>
  <button class="lb-btn lb-prev" aria-label="আগের ছবি">‹</button>
  <img src="" alt="">
  <button class="lb-btn lb-next" aria-label="পরের ছবি">›</button>
  <p></p>
</div>

<a class="to-top" href="#top" aria-label="উপরে যান"><svg viewBox="0 0 48 48" aria-hidden="true"><circle class="tt-bg" cx="24" cy="24" r="21"/><circle class="tt-ring" cx="24" cy="24" r="21" pathLength="100"/><path d="M24 31V17m-6 6 6-6 6 6"/></svg></a>
<a class="wa" href="https://wa.me/8801820193313" aria-label="হোয়াটসঅ্যাপে যোগাযোগ"><svg viewBox="0 0 32 32"><path d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3zm0 23.6a10.6 10.6 0 0 1-5.4-1.5l-.4-.2-3.9 1 1-3.8-.2-.4A10.6 10.6 0 1 1 16 26.6zm5.8-7.9c-.3-.2-1.9-.9-2.2-1s-.5-.2-.7.2-.8 1-1 1.2-.4.2-.7 0a8.7 8.7 0 0 1-4.3-3.8c-.3-.6.3-.5 1-1.7.1-.2 0-.4 0-.5l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.6 3.6 0 0 0-1.1 2.7 6.3 6.3 0 0 0 1.3 3.3 14.4 14.4 0 0 0 5.5 4.9c2 .9 2.8.9 3.8.8a3.2 3.2 0 0 0 2.1-1.5 2.6 2.6 0 0 0 .2-1.5c-.1-.1-.3-.2-.7-.4z"/></svg></a>
@endsection
