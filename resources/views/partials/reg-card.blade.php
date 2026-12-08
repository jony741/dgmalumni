{{-- Registration card: $person (paid Registration), $qr (inline SVG) --}}
<article class="reg-card" aria-label="নিবন্ধন কার্ড">
  <header>
    <svg viewBox="-50 -50 100 100" width="40" height="40" aria-hidden="true"><rect x="-32" y="-32" width="64" height="64" fill="#d9ad55"/><rect x="-32" y="-32" width="64" height="64" transform="rotate(45)" fill="#d9ad55"/><circle r="20" fill="#0d3b2e"/><text y="8" text-anchor="middle" font-family="Tiro Bangla" font-size="22" fill="#f6dc96">৫০</text></svg>
    <div><b>সুবর্ণজয়ন্তী উদযাপন</b><small>দারোগারহাট আবুল কাশেম ইসলামিয়া আলিম মাদ্রাসা</small></div>
  </header>
  <div class="rc-body">
    @include('partials.avatar', ['person' => $person])
    <div class="rc-info">
      <h2>{{ $person->name }}</h2>
      <p>{{ $person->last_class }} — {{ \App\Support\Bangla::number($person->batch) }}</p>
      <p class="rc-no">{{ $person->reg_no }}</p>
      <span class="chip-ok">✅ নিবন্ধিত ও ফি পরিশোধিত</span>
    </div>
  </div>
  <div class="rc-qr">
    <div class="qr">{!! $qr !!}</div>
    <small>অনুষ্ঠানে প্রবেশের সময় এই QR কোড দেখান</small>
  </div>
</article>
