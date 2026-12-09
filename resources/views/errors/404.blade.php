@extends('errors.layout')
@section('code', '404')
@section('title', 'পাতাটি খুঁজে পাওয়া যায়নি')
@section('message', 'আপনি যে ঠিকানায় এসেছেন সেটি নেই, অথবা সরিয়ে নেওয়া হয়েছে। ঠিকানাটি আবার দেখে নিন, কিংবা নিচের যেকোনো জায়গা থেকে শুরু করুন।')
@section('actions')
  <a class="btn btn-gold" href="{{ route('home') }}">মূল পাতায় ফিরুন →</a>
  <a class="btn btn-ghost" href="{{ route('register') }}">নিবন্ধন করুন</a>
  <a class="btn btn-ghost" href="{{ route('alumni.login') }}">লগইন</a>
@endsection
