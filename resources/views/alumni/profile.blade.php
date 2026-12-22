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
        <div class="f{{ $bad('mother_name') }}"><label for="mother">মাতার নাম</label><input id="mother" name="mother_name" value="{{ old('mother_name', $me->mother_name) }}"><div class="err">{{ $errors->first('mother_name') }}</div></div>
        <div class="f{{ $bad('gender') }}"><label for="gender">লিঙ্গ</label>
          <select id="gender" name="gender">
            <option value="">বাছাই করুন</option>
            @foreach (\App\Models\Registration::genderOptions('bn') as $value => $label)
              <option value="{{ $value }}" @selected(old('gender', $me->gender) === $value)>{{ $label }}</option>
            @endforeach
          </select><div class="err">{{ $errors->first('gender') }}</div></div>
        <div class="f{{ $bad('blood_group') }}"><label for="blood">রক্তের গ্রুপ</label>
          <select id="blood" name="blood_group">
            <option value="">বাছাই করুন</option>
            @foreach (\App\Models\Registration::BLOOD_GROUPS as $group)
              <option value="{{ $group }}" @selected(old('blood_group', $me->blood_group) === $group)>{{ $group }}</option>
            @endforeach
          </select><div class="err">{{ $errors->first('blood_group') }}</div></div>
        <div class="f{{ $bad('address') }}"><label for="address">গ্রাম / ঠিকানা</label><input id="address" name="address" value="{{ old('address', $me->address) }}"><div class="err">{{ $errors->first('address') }}</div></div>
        <div class="f"><label>মোবাইল নম্বর (লগইন)</label><input value="{{ $me->phone }}" disabled></div>
        <div class="f"><label>শ্রেণি / ব্যাচ</label><input value="{{ $me->last_class }} — {{ $me->batch }}" disabled></div>
        <div class="f{{ $bad('whatsapp') }}"><label for="wa">হোয়াটসঅ্যাপ নম্বর</label><input id="wa" name="whatsapp" value="{{ old('whatsapp', $me->whatsapp) }}" inputmode="tel"><div class="err">{{ $errors->first('whatsapp') }}</div></div>
        <div class="f{{ $bad('profession') }}"><label for="job">বর্তমান পেশা</label><input id="job" name="profession" value="{{ old('profession', $me->profession) }}"><div class="err">{{ $errors->first('profession') }}</div></div>
        <div class="f{{ $bad('organization_name') }}"><label for="org">প্রতিষ্ঠানের নাম</label><input id="org" name="organization_name" value="{{ old('organization_name', $me->organization_name) }}"><div class="err">{{ $errors->first('organization_name') }}</div></div>
        <div class="f full{{ $bad('organization_address') }}"><label for="orgaddr">প্রতিষ্ঠানের ঠিকানা</label><input id="orgaddr" name="organization_address" value="{{ old('organization_address', $me->organization_address) }}"><div class="err">{{ $errors->first('organization_address') }}</div></div>
        <div class="f full{{ $bad('location') }}"><label for="loc">বর্তমান অবস্থান</label>
          <select id="loc" name="location">
            <option value="">বাছাই করুন</option>
            @foreach ($locations as $location)
              <option value="{{ $location }}" @selected(old('location', $me->location) === $location)>{{ $location }}</option>
            @endforeach
          </select><div class="err">{{ $errors->first('location') }}</div></div>
        @include('partials.photo-input', ['label' => 'আপনার ছবি', 'current' => $me->photoUrl()])
        <div class="f full"><label class="check"><input type="checkbox" name="show_phone_to_batch" value="1" @checked(old('show_phone_to_batch', $me->show_phone_to_batch))> আমার মোবাইল / হোয়াটসঅ্যাপ নম্বর আমার ব্যাচের অন্যরা দেখতে পারবে</label></div>
      </div>
      <div class="cta"><button class="btn btn-gold" type="submit">সংরক্ষণ করুন</button></div>
    </form>
  </div>
</main>
@endsection
