@extends('layouts.app')

@section('title', 'লগইন — প্রাক্তন শিক্ষার্থী')

@section('content')
@include('partials.form-header')

<main class="form-page pattern">
  <div class="form-card reveal" style="max-width:520px">
    <div class="kicker">নিবন্ধিত প্রাক্তন শিক্ষার্থী</div>
    <h1 style="font-size:clamp(30px,5vw,44px)">লগ<span class="gold-text">ইন</span></h1>
    <p class="lead" style="margin-top:12px">নিবন্ধনের মোবাইল নম্বর ও পাসওয়ার্ড দিয়ে লগইন করে আপনার নিবন্ধন কার্ড ও ব্যাচের অন্যদের দেখুন।</p>

    @if (session('status'))
      <div class="alert ok" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('alumni.login.submit') }}" novalidate>
      @csrf
      <div class="fields" style="grid-template-columns:1fr">
        <div class="f{{ $errors->has('phone') ? ' invalid' : '' }}"><label for="phone">মোবাইল নম্বর</label><input id="phone" name="phone" value="{{ old('phone') }}" type="tel" inputmode="tel" placeholder="01XXXXXXXXX" required autocomplete="username"><div class="err">{{ $errors->first('phone') }}</div></div>
        <div class="f{{ $errors->has('password') ? ' invalid' : '' }}"><label for="password">পাসওয়ার্ড</label><input id="password" name="password" type="password" inputmode="numeric" required autocomplete="current-password"><div class="err">{{ $errors->first('password') }}</div></div>
        <div class="f"><label class="check"><input type="checkbox" name="remember" value="1"> এই ডিভাইসে লগইন থাকুক</label></div>
      </div>
      <div class="cta"><button class="btn btn-gold" type="submit">লগইন করুন →</button></div>
    </form>
    <p class="note">পাসওয়ার্ড ভুলে গেলে আয়োজকদের সাথে যোগাযোগ করুন — তারা আপনাকে পাসওয়ার্ড পাঠিয়ে দেবেন। এখনো নিবন্ধন না করে থাকলে <a href="{{ route('register') }}">এখানে নিবন্ধন করুন</a>।</p>
  </div>
</main>
@endsection
