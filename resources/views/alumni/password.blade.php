@extends('layouts.app')

@section('title', 'পাসওয়ার্ড পরিবর্তন')

@section('content')
@include('partials.form-header')

<main class="form-page pattern">
  <div class="form-card reveal">
    @include('partials.alumni-nav')
    <div class="kicker" style="margin-top:22px">নিরাপত্তা</div>
    <h1 style="font-size:clamp(28px,4.5vw,40px)">পাসওয়ার্ড <span class="gold-text">পরিবর্তন</span></h1>
    <p class="note">নিজের পাসওয়ার্ড সেট করলে আয়োজকরা আর সেটি দেখতে পারবেন না। ভুলে গেলে তারা শুধু নতুন পাসওয়ার্ড তৈরি করে দিতে পারবেন।</p>

    <form method="POST" action="{{ route('alumni.password.update') }}" novalidate>
      @csrf @method('PUT')
      <div class="fields" style="grid-template-columns:1fr;max-width:420px">
        <div class="f{{ $errors->has('current_password') ? ' invalid' : '' }}"><label for="cur">বর্তমান পাসওয়ার্ড</label><input id="cur" name="current_password" type="password" required autocomplete="current-password"><div class="err">{{ $errors->first('current_password') }}</div></div>
        <div class="f{{ $errors->has('password') ? ' invalid' : '' }}"><label for="new">নতুন পাসওয়ার্ড (কমপক্ষে ৮ অক্ষর)</label><input id="new" name="password" type="password" required autocomplete="new-password"><div class="err">{{ $errors->first('password') }}</div></div>
        <div class="f"><label for="new2">নতুন পাসওয়ার্ড আবার লিখুন</label><input id="new2" name="password_confirmation" type="password" required autocomplete="new-password"></div>
      </div>
      <div class="cta"><button class="btn btn-gold" type="submit">পরিবর্তন করুন</button></div>
    </form>
  </div>
</main>
@endsection
