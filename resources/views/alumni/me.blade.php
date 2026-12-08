@extends('layouts.app')

@section('title', 'আমার নিবন্ধন')

@section('content')
@include('partials.form-header')

<main class="form-page pattern">
  <div class="form-card reveal">
    @include('partials.alumni-nav')

    @if ($me->isPaid())
      <div class="kicker" style="margin-top:22px">আমার নিবন্ধন</div>
      @include('partials.reg-card', ['person' => $me, 'qr' => $qr])
      <div class="cta no-print"><button class="btn btn-gold" type="button" onclick="window.print()">কার্ড প্রিন্ট / সেভ করুন</button><a class="btn btn-ghost" href="{{ route('alumni.batch') }}">আমার ব্যাচ দেখুন →</a></div>
      <p class="note no-print">কার্ডটি স্ক্রিনশট নিয়ে রাখতে পারেন। অনুষ্ঠানে প্রবেশের সময় QR কোড স্ক্যান করে নিবন্ধন যাচাই করা হবে।</p>
    @else
      <div class="kicker" style="margin-top:22px">আমার নিবন্ধন</div>
      <h1 style="font-size:clamp(28px,4.5vw,40px)">নিবন্ধন সম্পন্ন, <span class="gold-text">ফি বাকি</span></h1>
      <dl class="info-list">
        <div><dt>নাম</dt><dd>{{ $me->name }}</dd></div>
        <div><dt>নিবন্ধন নম্বর</dt><dd>{{ $me->reg_no }}</dd></div>
        <div><dt>শ্রেণি / ব্যাচ</dt><dd>{{ $me->last_class }} — {{ $me->batch }}</dd></div>
      </dl>
      <p class="lead" style="margin-top:16px">ফি পরিশোধের পর আপনার নিবন্ধন কার্ড পাবেন এবং ব্যাচের অন্যদের দেখতে পারবেন।</p>
      @if ($payUrl)
        <div class="cta"><a class="btn btn-gold" href="{{ $payUrl }}">bKash দিয়ে ফি পরিশোধ করুন →</a></div>
      @else
        <p class="note">ফি পরিশোধের জন্য আয়োজকদের সাথে যোগাযোগ করুন।</p>
      @endif
    @endif
  </div>
</main>
@endsection
