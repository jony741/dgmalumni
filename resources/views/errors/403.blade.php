@extends('errors.layout')
@section('code', '403')
@section('title', 'এই পাতায় প্রবেশাধিকার নেই')
@section('message', 'পাতাটি দেখার অনুমতি আপনার নেই, অথবা লিংকটির মেয়াদ শেষ হয়ে গেছে। ফি পরিশোধের লিংক হলে মোবাইল নম্বর দিয়ে নতুন লিংক নিন।')
@section('actions')
  <a class="btn btn-gold" href="{{ route('payment.lookup') }}">মোবাইল নম্বর দিয়ে ফি পরিশোধ →</a>
  <a class="btn btn-ghost" href="{{ route('home') }}">মূল পাতা</a>
@endsection
