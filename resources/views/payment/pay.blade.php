@extends('layouts.app')

@section('title', 'নিবন্ধন ফি পরিশোধ')

@section('content')
@include('partials.form-header')

<main class="form-page pattern">
  <div class="form-card reveal">
    <div class="kicker">ধাপ ২ / ২</div>
    <h1 style="font-size:clamp(30px,5vw,44px)">নিবন্ধন ফি <span class="gold-text">পরিশোধ</span></h1>
    <p class="lead" style="margin-top:12px">আপনার তথ্য সংরক্ষিত হয়েছে। ফি পরিশোধের পর নিবন্ধন নিশ্চিত হবে।</p>

    @if (session('payment_error'))
      <div class="alert" role="alert">{{ session('payment_error') }}</div>
    @endif

    <dl class="info-list">
      <div><dt>নাম</dt><dd>{{ $registration->name }}</dd></div>
      <div><dt>মোবাইল</dt><dd>{{ \App\Support\Phone::mask($registration->phone) }}</dd></div>
      <div><dt>শ্রেণি / ব্যাচ</dt><dd>{{ $registration->last_class }} — {{ $registration->batch }}</dd></div>
    </dl>

    @include('partials.fee-note', ['fee' => $fee])

    <form method="POST" action="{{ $startUrl }}" id="payForm" data-once>
      @csrf
      <div class="cta"><button class="btn btn-gold" type="submit">bKash দিয়ে পরিশোধ করুন →</button></div>
    </form>
    <p class="note">পরে পরিশোধ করতে চাইলে যেকোনো সময় <a href="{{ route('payment.lookup') }}">এই পাতা</a> থেকে মোবাইল নম্বর দিয়ে আবার আসতে পারবেন।</p>
  </div>
</main>
@endsection
