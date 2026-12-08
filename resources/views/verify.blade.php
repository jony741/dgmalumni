@extends('layouts.app')

@section('title', 'নিবন্ধন যাচাই')

@section('content')
@include('partials.form-header')

<main class="form-page pattern">
  <div class="form-card reveal" style="max-width:520px;text-align:center">
    <div class="kicker" style="justify-content:center">নিবন্ধন যাচাই</div>
    @if ($registration->isPaid())
      <div class="verdict ok">✅ বৈধ নিবন্ধন</div>
    @else
      <div class="verdict bad">❌ ফি পরিশোধ হয়নি</div>
    @endif
    <div style="display:flex;justify-content:center;margin-top:18px">@include('partials.avatar', ['person' => $registration])</div>
    <h1 style="font-size:clamp(26px,4vw,34px);margin-top:14px">{{ $registration->name }}</h1>
    <dl class="info-list" style="text-align:left">
      <div><dt>নিবন্ধন নম্বর</dt><dd>{{ $registration->reg_no }}</dd></div>
      <div><dt>শ্রেণি / ব্যাচ</dt><dd>{{ $registration->last_class }} — {{ \App\Support\Bangla::number($registration->batch) }}</dd></div>
    </dl>
  </div>
</main>
@endsection
