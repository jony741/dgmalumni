@php
    use App\Http\Middleware\SetAdminLocale;
    $current = app()->getLocale();
@endphp
{{-- বাংলা | English switch for the admin panel. --}}
<div style="display:flex;{{ ($center ?? false) ? 'justify-content:center;margin-bottom:.5rem;' : '' }}">
  <div role="group" aria-label="{{ __('Language') }}"
       style="display:inline-flex;gap:2px;padding:3px;border-radius:9999px;border:1px solid rgba(127,127,127,.3);font-size:.8125rem;line-height:1">
    @foreach (SetAdminLocale::LOCALES as $code => $name)
      <form method="POST" action="{{ route('admin.locale', $code) }}" style="margin:0">
        @csrf
        <button type="submit" lang="{{ $code }}" @if ($code === $current) aria-current="true" @endif
                style="cursor:pointer;border:0;border-radius:9999px;padding:.4rem .75rem;font-weight:600;
                       {{ $code === $current ? 'background:var(--primary-600, #059669);color:#fff;' : 'background:transparent;color:inherit;opacity:.75;' }}">
          {{ $name }}
        </button>
      </form>
    @endforeach
  </div>
</div>
