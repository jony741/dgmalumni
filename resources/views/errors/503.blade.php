@extends('errors.layout')
@section('code', '503')
@section('title', 'রক্ষণাবেক্ষণের কাজ চলছে')
@section('message', 'ওয়েবসাইটটি কিছুক্ষণের জন্য বন্ধ আছে। শীঘ্রই আবার চালু হবে, ইন-শা-আল্লাহ।')
@section('actions')
  <button class="btn btn-gold" type="button" onclick="location.reload()">আবার চেষ্টা করুন</button>
@endsection
