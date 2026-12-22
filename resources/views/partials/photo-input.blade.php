{{-- Photo picker with instant preview. $current = URL of the saved photo, or null. --}}
@php $current = $current ?? null; @endphp
<div class="f full{{ $errors->has('photo') ? ' invalid' : '' }}">
  <label for="photo">{{ $label }}</label>
  <div class="photo-pick" data-photo-pick data-max-bytes="{{ \App\Support\Photo::MAX_KB * 1024 }}" data-min-px="{{ \App\Support\Photo::MIN_PX }}" data-shrink-px="{{ \App\Support\Photo::SIZE * 2 }}">
    <div class="pp-preview">
      <img data-pp-img src="{{ $current ?? '' }}" data-original="{{ $current ?? '' }}" alt="ছবির প্রিভিউ" @unless ($current) hidden @endunless>
      <svg data-pp-empty viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true" @if ($current) hidden @endif><circle cx="12" cy="8.5" r="4"/><path d="M4 21c1.2-4.2 4.4-6.5 8-6.5s6.8 2.3 8 6.5"/></svg>
    </div>
    <div class="pp-body">
      <div class="pp-actions">
        <label class="btn btn-ghost pp-btn" for="photo" data-pp-btn data-choose="ছবি বাছাই করুন" data-change="ছবি বদলান">{{ $current ? 'ছবি বদলান' : 'ছবি বাছাই করুন' }}</label>
        <button type="button" class="pp-clear" data-pp-clear hidden>বাতিল করুন</button>
      </div>
      <p class="pp-name" data-pp-name hidden></p>
      <p class="pp-hint">মুখ স্পষ্ট দেখা যায় এমন সাম্প্রতিক ছবি (পাসপোর্ট সাইজের মতো) · JPG, PNG বা WEBP · বড় ছবি নিজে থেকেই ছোট হয়ে যাবে। ছবিটি বর্গাকারে কেটে নেওয়া হবে।</p>
    </div>
    <input class="pp-input" id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
  </div>
  <div class="err" data-pp-err>{{ $errors->first('photo') }}</div>
</div>
