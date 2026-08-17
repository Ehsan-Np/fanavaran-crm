{{-- ثبت رزومه از داخل پنل (کارشناس منابع انسانی) — داخل قالب سامانه --}}
@php($isPublic = false)
@extends('layouts.app')
@section('title', 'ثبت رزومه — ' . $position->title)
@section('content')

<div class="card" style="max-width:760px">
  <div class="card-h">📝 ثبت رزومه — {{ $position->title }}
    <a class="btn btn-sm btn-outline" href="{{ route('recruitment.positions') }}">← موقعیت‌ها</a>
  </div>
  <div class="card-b">
    @include('recruitment._apply-form')
  </div>
</div>

@endsection
