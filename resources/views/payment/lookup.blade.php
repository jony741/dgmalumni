@extends('layouts.app')

@section('title', 'নিবন্ধন ফি পরিশোধ')

@section('content')
@include('partials.form-header')

<main class="form-page pattern">
  <div class="form-card reveal">
    <div class="kicker">আগে নিবন্ধন করেছেন?</div>
    <h1 style="font-size:clamp(30px,5vw,44px)">নিবন্ধন ফি <span class="gold-text">পরিশোধ</span></h1>
    <p class="lead" style="margin-top:12px">নিবন্ধনের সময় যে মোবাইল নম্বর দিয়েছিলেন সেটি লিখুন।</p>

    @if (session('lookup_paid'))
      <div class="alert ok" role="status">এই নম্বরের নিবন্ধন ফি ইতিমধ্যে পরিশোধ করা হয়েছে। আপনার নিবন্ধন নিশ্চিত।</div>
    @endif

    <form method="POST" action="{{ route('payment.lookup.submit') }}" novalidate>
      @csrf
      <div class="fields">
        <div class="f full{{ $errors->has('phone') ? ' invalid' : '' }}"><label for="phone">মোবাইল নম্বর <span class="req">*</span></label><input id="phone" name="phone" value="{{ old('phone') }}" type="tel" inputmode="tel" placeholder="01XXXXXXXXX" required autocomplete="tel"><div class="err">{{ $errors->first('phone') ?: 'সঠিক মোবাইল নম্বর দিন' }}</div></div>
      </div>
      @include('partials.fee-note', ['fee' => $fee])
      <div class="cta"><button class="btn btn-gold" type="submit">এগিয়ে যান →</button><a class="btn btn-ghost" href="{{ route('register') }}">নতুন নিবন্ধন</a></div>
    </form>
  </div>
</main>
@endsection
