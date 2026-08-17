@extends('layouts.app')
@section('title', 'ویرایش فرم — ' . $position->title)
@section('content')

<div class="card">
  <div class="card-h">🧩 ویرایش موقعیت شغلی و فرم‌ساز — {{ $position->title }}
    <a class="btn btn-sm btn-outline" href="{{ route('recruitment.positions') }}">← بازگشت</a>
  </div>
  <div class="card-b">
    <form method="POST" action="{{ route('recruitment.positions.update', $position) }}">
      @csrf @method('PUT')
      <div style="display:grid;gap:12px">
        <div style="display:grid;grid-template-columns:1fr 2fr;gap:10px">
          <div><label>عنوان شغل *</label><input name="title" value="{{ $position->title }}" required></div>
          <div><label>توضیحات</label><input name="description" value="{{ $position->description }}"></div>
        </div>
        @include('recruitment._builder', ['builderId' => 'editPos', 'schema' => $position->form_schema ?? []])
        <div style="display:flex;gap:20px">
          <label style="display:flex;gap:6px;align-items:center;font-weight:400"><input type="checkbox" name="active" value="1" @checked($position->active) style="width:auto"> فعال</label>
          <label style="display:flex;gap:6px;align-items:center;font-weight:400"><input type="checkbox" name="is_public" value="1" @checked($position->is_public) style="width:auto"> فرم عمومی فعال</label>
        </div>
        <div><button class="btn btn-gold">ذخیره فرم</button>
        <a class="btn btn-outline" href="{{ route('recruitment.apply', $position) }}" target="_blank">👁 پیش‌نمایش فرم</a></div>
      </div>
    </form>
  </div>
</div>
@endsection
