@php use App\Models\ActivityLog; @endphp
<div style="display:grid;gap:.75rem;font-size:.875rem">
  <div style="display:grid;grid-template-columns:max-content 1fr;gap:.25rem 1rem">
    <span style="opacity:.6">{{ __('When') }}</span><span>{{ $log->created_at->format('d M Y, h:i:s A') }} ({{ $log->created_at->diffForHumans() }})</span>
    <span style="opacity:.6">{{ __('Who') }}</span><span><b>{{ $log->causerDisplay() }}</b></span>
    <span style="opacity:.6">{{ __('What') }}</span><span>{{ $log->displayDescription() }}</span>
    <span style="opacity:.6">{{ __('Record') }}</span><span>{{ $log->subjectKind() }}: {{ $log->subject_label }}</span>
    @if ($log->ip)<span style="opacity:.6">{{ __('IP address') }}</span><span>{{ $log->ip }}</span>@endif
  </div>

  @if ($log->changes)
    <table style="width:100%;border-collapse:collapse">
      <thead>
        <tr style="text-align:left;border-bottom:1px solid rgba(127,127,127,.3)">
          <th style="padding:.4rem .5rem">{{ __('Field') }}</th>
          @unless ($log->event === 'created')<th style="padding:.4rem .5rem">{{ __('Before') }}</th>@endunless
          <th style="padding:.4rem .5rem">{{ $log->event === 'created' ? __('Value') : __('After') }}</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($log->changes as $field => $change)
          <tr style="border-bottom:1px solid rgba(127,127,127,.15);vertical-align:top">
            <td style="padding:.4rem .5rem;font-weight:600;white-space:nowrap">{{ ActivityLog::fieldLabel($field) }}</td>
            @foreach ($log->event === 'created' ? ['new'] : ['old', 'new'] as $side)
              @php $value = $change[$side] ?? null; @endphp
              <td style="padding:.4rem .5rem;color:{{ $side === 'old' ? '#b91c1c' : '#047857' }}">
                @if ($field === 'photo_path' && $value && Storage::disk('public')->exists($value))
                  <img src="{{ asset('storage/'.$value) }}" alt="" style="width:72px;height:72px;object-fit:cover;border-radius:6px">
                @else
                  <div style="white-space:pre-wrap;word-break:break-word">{{ ActivityLog::displayValue($field, $value) }}</div>
                @endif
              </td>
            @endforeach
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</div>
