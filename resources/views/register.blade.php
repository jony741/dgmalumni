@extends('layouts.app')

@section('title', 'প্রাক্তন শিক্ষার্থী নিবন্ধন')

@php
    // Adds the "invalid" class used by the stylesheet when the server rejects a field.
    $bad = fn (string $field) => $errors->has($field) ? ' invalid' : '';
@endphp

@section('content')
@include('partials.form-header')

<main class="form-page pattern">
  <div class="form-card reveal">
    <div class="kicker">সুবর্ণজয়ন্তী উদযাপন</div>
    <h1 style="font-size:clamp(30px,5vw,44px)">প্রাক্তন শিক্ষার্থী <span class="gold-text">নিবন্ধন</span></h1>

    @if (session('registered'))
      <div class="done show" id="done">
        <svg viewBox="-50 -50 100 100" width="90" height="90" aria-hidden="true"><rect x="-32" y="-32" width="64" height="64" fill="#d9ad55"/><rect x="-32" y="-32" width="64" height="64" transform="rotate(45)" fill="#d9ad55"/><path d="M-16 0l10 10 22-22" fill="none" stroke="#0d3b2e" stroke-width="7" stroke-linecap="round"/></svg>
        <h2 style="margin-top:16px">জাযাকাল্লাহু খাইরান!</h2>
        <p class="lead" style="margin:10px auto 0">আপনার নিবন্ধনের তথ্য গ্রহণ করা হয়েছে। শীঘ্রই হোয়াটসঅ্যাপে আপনার সাথে যোগাযোগ করা হবে, ইন-শা-আল্লাহ।</p>
        <div class="cta" style="justify-content:center"><a class="btn btn-ghost" href="{{ route('home') }}">মূল পাতায় ফিরুন</a></div>
      </div>
    @else
    <p class="lead" style="margin-top:12px">আপনার তথ্য দিয়ে নিবন্ধন করুন। আয়োজক টিমে যুক্ত হতে চাইলে নিচের ঘরে টিক দিন। <span class="req">*</span> চিহ্নিত ঘর অবশ্যই পূরণ করতে হবে।</p>

    @if ($paymentsEnabled)
      <a class="returning" href="{{ route('payment.lookup') }}">
        <svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true"><path d="M3 7h18v10H3z" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="2.6" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M6 10v4M18 10v4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <span><b>আগে নিবন্ধন করেছেন কিন্তু ফি দেননি?</b>আবার ফর্ম পূরণের দরকার নেই, শুধু মোবাইল নম্বর দিয়ে ফি পরিশোধ করুন</span>
        <em>এখানে ফি পরিশোধ করুন →</em>
      </a>
    @endif

    <form id="regForm" method="POST" action="{{ route('register.store') }}" enctype="multipart/form-data" novalidate>
      @csrf
      <div class="fields">
        <div class="f full{{ $bad('name') }}"><label for="name">পূর্ণ নাম <span class="req">*</span></label><input id="name" name="name" value="{{ old('name') }}" required autocomplete="name"><div class="err">{{ $errors->first('name') ?: 'নাম লিখুন' }}</div></div>
        <div class="f{{ $bad('father_name') }}"><label for="father">পিতার নাম</label><input id="father" name="father_name" value="{{ old('father_name') }}"><div class="err">{{ $errors->first('father_name') }}</div></div>
        <div class="f{{ $bad('mother_name') }}"><label for="mother">মাতার নাম</label><input id="mother" name="mother_name" value="{{ old('mother_name') }}"><div class="err">{{ $errors->first('mother_name') }}</div></div>
        <div class="f{{ $bad('gender') }}"><label for="gender">লিঙ্গ</label>
          <select id="gender" name="gender">
            <option value="">বাছাই করুন</option>
            @foreach (\App\Models\Registration::genderOptions('bn') as $value => $label)
              <option value="{{ $value }}" @selected(old('gender') === $value)>{{ $label }}</option>
            @endforeach
          </select><div class="err">{{ $errors->first('gender') }}</div></div>
        <div class="f{{ $bad('blood_group') }}"><label for="blood">রক্তের গ্রুপ</label>
          <select id="blood" name="blood_group">
            <option value="">বাছাই করুন</option>
            @foreach (\App\Models\Registration::BLOOD_GROUPS as $group)
              <option value="{{ $group }}" @selected(old('blood_group') === $group)>{{ $group }}</option>
            @endforeach
          </select><div class="err">{{ $errors->first('blood_group') }}</div></div>
        <div class="f{{ $bad('address') }}"><label for="village">গ্রাম / ঠিকানা</label><input id="village" name="address" value="{{ old('address') }}"><div class="err">{{ $errors->first('address') }}</div></div>
        <div class="f{{ $bad('last_class') }}"><label for="level">সর্বশেষ যে শ্রেণি পর্যন্ত পড়েছেন <span class="req">*</span></label>
          <select id="level" name="last_class" required>
            <option value="">বাছাই করুন</option>
            @foreach ($classes as $class)
              <option value="{{ $class }}" @selected(old('last_class') === $class)>{{ $class }}</option>
            @endforeach
          </select><div class="err">{{ $errors->first('last_class') ?: 'একটি বাছাই করুন' }}</div></div>
        <div class="f{{ $bad('batch') }}"><label for="batch">পাসের সাল / ব্যাচ <span class="req">*</span></label><input id="batch" name="batch" value="{{ old('batch') }}" inputmode="numeric" autocomplete="off" placeholder="যেমন: ২০০৫" data-year-min="{{ \App\Models\Registration::FIRST_BATCH_YEAR }}" data-year-max="{{ \App\Models\Registration::LAST_BATCH_YEAR }}" required><div class="err">{{ $errors->first('batch') ?: '১৯৮০ থেকে ২০২৬ সালের মধ্যে লিখুন (যেমন: ২০০৫)' }}</div></div>
        <div class="f{{ $bad('phone') }}"><label for="phone">মোবাইল নম্বর <span class="req">*</span></label><input id="phone" name="phone" value="{{ old('phone') }}" type="tel" inputmode="tel" placeholder="01XXXXXXXXX" required autocomplete="tel"><div class="err">{{ $errors->first('phone') ?: 'সঠিক মোবাইল নম্বর দিন' }}</div></div>
        <div class="f{{ $bad('whatsapp') }}"><label for="wa">হোয়াটসঅ্যাপ নম্বর</label><input id="wa" name="whatsapp" value="{{ old('whatsapp') }}" type="text" inputmode="tel" placeholder="মোবাইল থেকে ভিন্ন হলে"><div class="err">{{ $errors->first('whatsapp') }}</div></div>
        <div class="f{{ $bad('location') }}"><label for="loc">বর্তমান অবস্থান</label>
          <select id="loc" name="location">
            <option value="">বাছাই করুন</option>
            @foreach ($locations as $location)
              <option value="{{ $location }}" @selected(old('location') === $location)>{{ $location }}</option>
            @endforeach
          </select><div class="err">{{ $errors->first('location') }}</div></div>
        <div class="f{{ $bad('profession') }}"><label for="job">বর্তমান পেশা</label><input id="job" name="profession" value="{{ old('profession') }}" placeholder="ব্যবসা, চাকরি, শিক্ষকতা…"><div class="err">{{ $errors->first('profession') }}</div></div>
        <div class="f{{ $bad('organization_name') }}"><label for="org">প্রতিষ্ঠানের নাম</label><input id="org" name="organization_name" value="{{ old('organization_name') }}" placeholder="যেখানে কাজ করেন"><div class="err">{{ $errors->first('organization_name') }}</div></div>
        <div class="f full{{ $bad('organization_address') }}"><label for="orgaddr">প্রতিষ্ঠানের ঠিকানা</label><input id="orgaddr" name="organization_address" value="{{ old('organization_address') }}"><div class="err">{{ $errors->first('organization_address') }}</div></div>
        @include('partials.photo-input', ['label' => 'আপনার ছবি (ঐচ্ছিক)'])
      </div>
      @if ($paymentsEnabled)
        @include('partials.fee-note', ['fee' => $fee])
        <div class="cta"><button class="btn btn-gold" type="submit">তথ্য জমা দিয়ে ফি পরিশোধ করুন →</button></div>
        <p class="note">আগে নিবন্ধন করেছেন কিন্তু ফি দেননি? <a href="{{ route('payment.lookup') }}">এখানে ফি পরিশোধ করুন</a></p>
      @else
        <div class="cta"><button class="btn btn-gold" type="submit">নিবন্ধন সম্পন্ন করুন</button></div>
      @endif
    </form>
    @endif
  </div>
</main>
@endsection
