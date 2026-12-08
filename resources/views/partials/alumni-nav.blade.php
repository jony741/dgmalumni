<nav class="member-nav" aria-label="সদস্য মেনু">
  <a href="{{ route('alumni.me') }}" @class(['on' => request()->routeIs('alumni.me')])>আমার নিবন্ধন</a>
  <a href="{{ route('alumni.batch') }}" @class(['on' => request()->routeIs('alumni.batch')])>আমার ব্যাচ</a>
  <a href="{{ route('alumni.profile') }}" @class(['on' => request()->routeIs('alumni.profile')])>প্রোফাইল</a>
  <a href="{{ route('alumni.password') }}" @class(['on' => request()->routeIs('alumni.password')])>পাসওয়ার্ড</a>
  <form method="POST" action="{{ route('alumni.logout') }}">@csrf<button type="submit">লগআউট</button></form>
</nav>
@if (session('status'))
  <div class="alert ok" role="status">{{ session('status') }}</div>
@endif
@if (session('status_error'))
  <div class="alert" role="alert">{{ session('status_error') }}</div>
@endif
