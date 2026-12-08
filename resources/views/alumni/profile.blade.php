@extends('layouts.app')

@section('title', 'আমার প্রোফাইল')

@php $bad = fn (string $f) => $errors->has($f) ? ' invalid' : ''; @endphp

@section('content')
@include('partials.form-header')

<main class="form-page pattern">
  <div class="form-card reveal">
    @include('partials.alumni-nav')
    <div class="kicker" style="margin-top:22px">প্রোফাইল</div>
    <h1 style="font-size:clamp(28px,4.5vw,40px)">আমার <span class="gold-text">তথ্য</span></h1>
    <p class="note">মোবাইল নম্বর, শ্রেণি ও ব্যাচ পরিবর্তন করতে আয়োজকদের সাথে যোগাযোগ করুন।</p>

    <form method="POST" action="{{ route('alumni.profile.update') }}" enctype="multipart/form-data" novalidate>
      @csrf @method('PUT')
      <div class="fields">
        <div class="f full{{ $bad('name') }}"><label for="name">পূর্ণ নাম <span class="req">*</span></label><input id="name" name="name" value="{{ old('name', $me->name) }}" required><div class="err">{{ $errors->first('name') }}</div></div>
        <div class="f{{ $bad('father_name') }}"><label for="father">পিতার নাম</label><input id="father" name="father_name" value="{{ old('father_name', $me->father_name) }}"><div class="err">{{ $errors->first('father_name') }}</div></div>
        <div class="f{{ $bad('address') }}"><label for="address">গ্রাম / ঠিকানা</label><input id="address" name="address" value="{{ old('address', $me->address) }}"><div class="err">{{ $errors->first('address') }}</div></div>
        <div class="f"><label>মোবাইল নম্বর (লগইন)</label><input value="{{ $me->phone }}" disabled></div>
        <div class="f"><label>শ্রেণি / ব্যাচ</label><input value="{{ $me->last_class }} — {{ $me->batch }}" disabled></div>
        <div class="f{{ $bad('whatsapp') }}"><label for="wa">হোয়াটসঅ্যাপ নম্বর</label><input id="wa" name="whatsapp" value="{{ old('whatsapp', $me->whatsapp) }}" inputmode="tel"><div class="err">{{ $errors->first('whatsapp') }}</div></div>
        <div class="f{{ $bad('profession') }}"><label for="job">বর্তমান পেশা</label><input id="job" name="profession" value="{{ old('profession', $me->profession) }}"><div class="err">{{ $errors->first('profession') }}</div></div>
        <div class="f full{{ $bad('location') }}"><label for="loc">বর্তমান অবস্থান</label>
          <select id="loc" name="location">
            <option value="">বাছাই করুন</option>
            @foreach ($locations as $location)
              <option value="{{ $location }}" @selected(old('location', $me->location) === $location)>{{ $location }}</option>
            @endforeach
          </select><div class="err">{{ $errors->first('location') }}</div></div>
        <div class="f full{{ $bad('photo') }}"><label for="photo">ছবি {{ $me->photo_path ? '(নতুন ছবি দিলে পুরোনোটি বদলে যাবে)' : '' }}</label><input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"><div class="err">{{ $errors->first('photo') }}</div></div>
        <div class="f full{{ $bad('memory') }}"><label for="memory">মাদ্রাসা নিয়ে একটি স্মৃতি</label><textarea id="memory" name="memory">{{ old('memory', $me->memory) }}</textarea><div class="err">{{ $errors->first('memory') }}</div></div>
        <div class="f full"><label class="check"><input type="checkbox" name="show_phone_to_batch" value="1" @checked(old('show_phone_to_batch', $me->show_phone_to_batch))> আমার মোবাইল / হোয়াটসঅ্যাপ নম্বর আমার ব্যাচের অন্যরা দেখতে পারবে</label></div>
      </div>
      <div class="cta"><button class="btn btn-gold" type="submit">সংরক্ষণ করুন</button></div>
    </form>
  </div>
</main>
@endsection
