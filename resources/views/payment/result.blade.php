@extends('layouts.app')

@section('title', $payment->isCompleted() ? 'নিবন্ধন সম্পন্ন' : 'পেমেন্টের অবস্থা')

@section('content')
@include('partials.form-header')

<main class="form-page pattern">
  <div class="form-card reveal">
    @if ($payment->isCompleted())
      <div class="done show">
        <svg viewBox="-50 -50 100 100" width="90" height="90" aria-hidden="true"><rect x="-32" y="-32" width="64" height="64" fill="#d9ad55"/><rect x="-32" y="-32" width="64" height="64" transform="rotate(45)" fill="#d9ad55"/><path d="M-16 0l10 10 22-22" fill="none" stroke="#0d3b2e" stroke-width="7" stroke-linecap="round"/></svg>
        <h2 style="margin-top:16px">জাযাকাল্লাহু খাইরান!</h2>
        <p class="lead" style="margin:10px auto 0">আপনার ফি পরিশোধ ও নিবন্ধন সম্পন্ন হয়েছে। শীঘ্রই হোয়াটসঅ্যাপে আপনার সাথে যোগাযোগ করা হবে, ইন-শা-আল্লাহ।</p>
        <dl class="info-list" style="text-align:left">
          <div><dt>নাম</dt><dd>{{ $registration->name }}</dd></div>
          <div><dt>নিবন্ধন ফি</dt><dd>{{ \App\Support\Bangla::taka($payment->amount) }}</dd></div>
          <div><dt>bKash TrxID</dt><dd><b>{{ $payment->trx_id }}</b></dd></div>
          <div><dt>সময়</dt><dd>{{ $payment->paid_at?->timezone(config('app.timezone'))->format('d/m/Y h:i A') }}</dd></div>
        </dl>
        <div class="credentials">
          <p style="margin:0 0 8px"><b style="font-size:16px;letter-spacing:0">লগইনের তথ্য — সংরক্ষণ করে রাখুন</b></p>
          <dl class="info-list" style="margin-top:6px">
            <div><dt>নিবন্ধন নম্বর</dt><dd><b>{{ $registration->reg_no }}</b></dd></div>
            <div><dt>মোবাইল</dt><dd>{{ $registration->phone }}</dd></div>
            @if ($password)
              <div><dt>পাসওয়ার্ড</dt><dd><b>{{ $password }}</b></dd></div>
            @endif
          </dl>
          <p class="note">এই মোবাইল নম্বর ও পাসওয়ার্ড দিয়ে লগইন করে আপনার নিবন্ধন কার্ড (QR কোডসহ) ও ব্যাচের অন্যদের দেখতে পারবেন। এই পাতার স্ক্রিনশট নিয়ে রাখুন।</p>
        </div>
        <div class="cta" style="justify-content:center"><a class="btn btn-gold" href="{{ route('alumni.login') }}">লগইন করে কার্ড দেখুন →</a><a class="btn btn-ghost" href="{{ route('home') }}">মূল পাতা</a></div>
      </div>
    @elseif ($pending)
      <div class="kicker">পেমেন্টের অবস্থা</div>
      <h1 style="font-size:clamp(28px,4.5vw,40px)">পেমেন্ট <span class="gold-text">যাচাই করা হচ্ছে</span></h1>
      <p class="lead" style="margin-top:12px">bKash থেকে এখনো নিশ্চিত উত্তর পাওয়া যায়নি। আপনার অ্যাকাউন্ট থেকে টাকা কাটা হয়ে থাকলে কয়েক মিনিটের মধ্যে নিবন্ধন স্বয়ংক্রিয়ভাবে নিশ্চিত হবে — আবার পরিশোধ করবেন না।</p>
      <div class="cta"><a class="btn btn-gold" href="{{ request()->fullUrl() }}">আবার দেখুন</a></div>
    @else
      <div class="kicker">পেমেন্টের অবস্থা</div>
      <h1 style="font-size:clamp(28px,4.5vw,40px)">পেমেন্ট <span class="gold-text">{{ $payment->status === \App\Enums\PaymentStatus::Cancelled ? 'বাতিল হয়েছে' : 'সম্পন্ন হয়নি' }}</span></h1>
      <p class="lead" style="margin-top:12px">আপনার অ্যাকাউন্ট থেকে কোনো টাকা কাটা হয়নি। আপনার নিবন্ধনের তথ্য সংরক্ষিত আছে — নিচের বোতাম চেপে আবার চেষ্টা করুন।</p>
      @if ($retryUrl)
        <div class="cta"><a class="btn btn-gold" href="{{ $retryUrl }}">আবার পরিশোধ করুন →</a><a class="btn btn-ghost" href="{{ route('home') }}">মূল পাতা</a></div>
      @endif
    @endif
  </div>
</main>
@endsection
