@extends('layouts.app')

@section('title', 'সুবর্ণজয়ন্তী প্রোফাইল ছবির ফ্রেম')
@section('description', 'আপনার প্রোফাইল ছবিতে যুক্ত করুন দারোগারহাট আবুল কাশেম ইসলামিয়া আলিম মাদ্রাসার সুবর্ণজয়ন্তীর বিশেষ ফ্রেম।')

@php
    // Versioned by file time, so replacing a file reaches every visitor at once.
    $asset = fn (string $path) => asset($path).'?v='.@filemtime(public_path($path));

    // Official artwork: replace this one file (1080×1080 PNG, transparent where the photo shows).
    $shareUrl = route('photo-frame');
    $shareText = 'আমি আসছি, আপনি আসছেন তো? সুবর্ণজয়ন্তীর ফ্রেমে আপনার প্রোফাইল ছবি তৈরি করুন:';
    $frame = $asset('assets/images/frames/golden-jubilee-frame.png');
@endphp

@push('head')
<meta property="og:type" content="website">
<meta property="og:title" content="সুবর্ণজয়ন্তী প্রোফাইল ছবির ফ্রেম">
<meta property="og:description" content="আপনার প্রোফাইল ছবিতে যুক্ত করুন মাদ্রাসার সুবর্ণজয়ন্তীর বিশেষ ফ্রেম।">
<meta property="og:url" content="{{ route('photo-frame') }}">
<meta property="og:image" content="{{ asset('assets/images/icon-512.png') }}">
<link rel="stylesheet" href="{{ $asset('assets/css/photo-frame.css') }}">
@endpush

@push('scripts')
<script src="{{ $asset('assets/js/photo-frame.js') }}" defer></script>
@endpush

@section('content')
@include('partials.form-header')

<main class="form-page pattern pf-page">
  <div class="pf-banner center reveal">
    <div class="kicker">সুবর্ণজয়ন্তী · ৫০ বছর</div>
    <h1>সুবর্ণজয়ন্তীর আনন্দ <span class="gold-text">ছড়িয়ে দিন সবার মাঝে</span></h1>
    <p class="lead">আপনার প্রোফাইল ছবিতে যুক্ত করুন দারোগারহাট আবুল কাশেম ইসলামিয়া আলিম মাদ্রাসার সুবর্ণজয়ন্তীর বিশেষ ফ্রেম।</p>
    <ol class="pf-steps">
      <li><b>১</b>আপনার ছবি নির্বাচন করুন।</li>
      <li><b>২</b>ছবিটি ফ্রেমের মধ্যে সুন্দরভাবে সাজান।</li>
      <li><b>৩</b>তৈরি করা ছবি ডাউনলোড করে Facebook প্রোফাইলে ব্যবহার করুন।</li>
    </ol>
  </div>

  <div class="form-card pf-card" id="photoFrame" data-frame="{{ $frame }}" data-filename="darogarhat-golden-jubilee-profile.png" data-share-text="{{ $shareText }} {{ $shareUrl }}">
    <noscript><div class="alert">এই পাতাটি ব্যবহার করতে ব্রাউজারে JavaScript চালু করুন।</div></noscript>
    <div class="alert pf-webview" data-pf="webview" hidden>আপনি Facebook বা অন্য অ্যাপের ভেতর থেকে পাতাটি দেখছেন। এখানে ডাউনলোড কাজ না করলে মেনু (⋮ বা ⋯) থেকে <b>Chrome</b> বা <b>Safari</b>-তে খুলুন।</div>

    <div class="pf-editor">
      <div class="pf-stage" data-pf="stage">
        <canvas data-pf="canvas" width="1080" height="1080" role="img" aria-label="ফ্রেমসহ ছবির প্রিভিউ" aria-describedby="pfHelp"></canvas>
        <label class="pf-drop" for="pfFile" data-pf="drop">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h3l1.6-2.5h6.8L17 8h3v11H4z"/><circle cx="12" cy="13" r="3.4"/></svg>
          <b>ছবি নির্বাচন করুন</b>
          <span>JPG, PNG বা WebP · সর্বোচ্চ ১০ MB</span>
        </label>
      </div>

      <div class="pf-panel">
        <input class="pf-file" id="pfFile" data-pf="file" type="file" accept="image/jpeg,image/png,image/webp">
        <div class="alert pf-error" data-pf="error" role="alert" hidden></div>

        <div data-pf="start">
          <label class="btn btn-gold pf-wide" for="pfFile">ছবি নির্বাচন করুন</label>
          <p class="note">ক্যামেরায় তোলা বা গ্যালারির ছবি দিতে পারেন। মুখ স্পষ্ট দেখা যায় এমন ছবি সবচেয়ে সুন্দর হবে।</p>
        </div>

        <div data-pf="tools" hidden>
          <p class="pf-help" id="pfHelp">আঙুল বা মাউস দিয়ে টেনে ছবি সরান। বড়-ছোট করতে দুই আঙুল বা নিচের স্লাইডার ব্যবহার করুন।</p>
          <label for="pfZoom">ছবির আকার</label>
          <div class="pf-zoom">
            <button type="button" data-pf="out" aria-label="ছোট করুন">−</button>
            <input id="pfZoom" data-pf="zoom" type="range" min="1" max="4" step="0.01" value="1">
            <button type="button" data-pf="in" aria-label="বড় করুন">+</button>
          </div>
          <div class="pf-row">
            <button type="button" class="btn btn-ghost" data-pf="reset">আগের মতো করুন</button>
            <label class="btn btn-ghost" for="pfFile">অন্য ছবি দিন</label>
          </div>
          <button type="button" class="btn btn-gold pf-wide" data-pf="make">ছবি তৈরি করুন</button>
        </div>

        <p class="pf-privacy"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>আপনার ছবি আপনার ডিভাইসেই থাকে। আমাদের সার্ভারে কোনো ছবি আপলোড বা সংরক্ষণ করা হয় না।</p>
      </div>
    </div>

    <section class="pf-result" data-pf="result" tabindex="-1" aria-labelledby="pfDone" hidden>
      <img data-pf="output" alt="সুবর্ণজয়ন্তীর ফ্রেমসহ আপনার ছবি" width="1080" height="1080">
      <div>
        <h2 id="pfDone">আপনার ছবি <span class="gold-text">তৈরি!</span></h2>
        <p>ছবিটি ডাউনলোড করে Facebook Profile Picture হিসেবে আপলোড করুন।</p>
        <div class="cta">
          <a class="btn btn-gold" data-pf="download">ডাউনলোড করুন</a>
          <button type="button" class="btn btn-ghost" data-pf="share" hidden>ছবি শেয়ার করুন</button>
        </div>
        <p class="alert" data-pf="shareError" role="alert" hidden>এই ব্রাউজার থেকে সরাসরি শেয়ার করা যাচ্ছে না। ছবিটি ডাউনলোড করে শেয়ার করুন।</p>
        <p class="note">ডাউনলোড না হলে ছবিটির ওপর কিছুক্ষণ চেপে ধরে সংরক্ষণ করুন।</p>
      </div>
    </section>
  </div>

  <section class="form-card pf-card pf-facebook reveal" aria-labelledby="pfFb">
    <h2 id="pfFb">Facebook-এ যেভাবে দেবেন</h2>
    <ol>
      <li>উপরের বাটন থেকে ছবিটি ডাউনলোড করুন।</li>
      <li>Facebook-এ আপনার প্রোফাইলে গিয়ে প্রোফাইল ছবির ওপর চাপ দিন।</li>
      <li>নতুন প্রোফাইল ছবি নির্বাচন করার অপশনে গিয়ে ডাউনলোড করা ছবিটি বেছে নিন।</li>
      <li>পুরো ফ্রেম গোল অংশের ভেতরে রেখে সংরক্ষণ করুন।</li>
    </ol>
    <p class="note">এই ওয়েবসাইট আপনার Facebook অ্যাকাউন্টে প্রবেশ করে না এবং কখনো পাসওয়ার্ড চায় না।</p>
  </section>

  <section class="form-card pf-card pf-invite center reveal" aria-labelledby="pfInvite">
    <h2 id="pfInvite">আমি আসছি, <span class="gold-text">আপনি আসছেন তো?</span></h2>
    <p>বন্ধু ও সহপাঠীদের এই পাতার লিংক পাঠান, তাঁরাও ফ্রেমসহ ছবি তৈরি করতে পারবেন।</p>
    <div class="cta">
      <a class="btn btn-gold" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($shareUrl) }}" target="_blank" rel="noopener noreferrer">Facebook-এ শেয়ার</a>
      <a class="btn btn-ghost" href="https://wa.me/?text={{ rawurlencode($shareText.' '.$shareUrl) }}" target="_blank" rel="noopener noreferrer">WhatsApp-এ পাঠান</a>
      <button type="button" class="btn btn-ghost" id="pfCopy" data-link="{{ $shareUrl }}">লিংক কপি করুন</button>
    </div>
  </section>
</main>
@endsection
