<header class="nav solid">
  <div class="wrap">
    <a class="brand" href="{{ route('home') }}">
      @include('partials.brand')
    </a>
    <div style="display:flex;gap:10px;align-items:center">
      @unless (request()->routeIs('alumni.*'))
        <a class="btn btn-ghost" href="{{ route('alumni.login') }}" style="min-height:44px;padding:0 16px;white-space:nowrap">লগইন</a>
      @endunless
      <a class="btn btn-ghost" href="{{ route('home') }}" style="min-height:44px;padding:0 16px;white-space:nowrap">← মূল পাতা</a>
    </div>
  </div>
</header>
