@if ($person->photo_path)
  <img class="m-photo" src="{{ $person->photoUrl() }}" alt="{{ $person->name }}" loading="lazy">
@else
  <div class="m-photo m-initial" aria-hidden="true">{{ mb_substr($person->name, 0, 1) }}</div>
@endif
