@extends('layouts.app')

@section('title', 'আমার ব্যাচ — '.$me->batch)

@section('content')
@include('partials.form-header')

<main class="form-page pattern">
  <div class="form-card reveal" style="max-width:980px">
    @include('partials.alumni-nav')
    <div class="kicker" style="margin-top:22px">আমার ব্যাচ</div>
    <h1 style="font-size:clamp(28px,4.5vw,40px)">ব্যাচ <span class="gold-text">{{ \App\Support\Bangla::number($me->batch) }}</span></h1>
    <p class="lead" style="margin-top:8px">নিবন্ধিত ও ফি পরিশোধিত: {{ \App\Support\Bangla::number($members->count()) }} জন@if ($pending->isNotEmpty()) · ফি বাকি: {{ \App\Support\Bangla::number($pending->count()) }} জন@endif</p>

    <div class="members">
      @foreach ($members as $m)
        <div class="member{{ $m->is($me) ? ' me' : '' }}">
          @include('partials.avatar', ['person' => $m])
          <div>
            <h3>{{ $m->name }}@if ($m->is($me)) <small>(আপনি)</small>@endif</h3>
            <p>{{ $m->last_class }}@if ($m->profession) · {{ $m->profession }}@endif</p>
            @if ($m->location)<p class="note" style="margin:0">{{ $m->location }}</p>@endif
            @if ($m->show_phone_to_batch && ($m->whatsapp || $m->phone))
              <p class="m-contact">
                @if ($m->phone)<a href="tel:+88{{ $m->phone }}">{{ $m->phone }}</a>@endif
                @if ($m->whatsapp ?: $m->phone)<a href="https://wa.me/88{{ $m->whatsapp ?: $m->phone }}" target="_blank" rel="noopener">WhatsApp</a>@endif
              </p>
            @endif
            <span class="chip-ok sm">✅ পরিশোধিত</span>
          </div>
        </div>
      @endforeach
    </div>

    @if ($pending->isNotEmpty())
      <h2 style="font-size:24px;margin-top:36px">ফি বাকি আছে</h2>
      <p class="note">এঁরা নিবন্ধন করেছেন কিন্তু ফি এখনো পরিশোধ করেননি — মনে করিয়ে দিতে পারেন।</p>
      <ul class="pending-list">
        @foreach ($pending as $name)<li>{{ $name }}</li>@endforeach
      </ul>
    @endif
  </div>
</main>
@endsection
