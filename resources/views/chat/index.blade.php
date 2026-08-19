@extends('layouts.app')
@section('title', 'گفتگو — چت گروهی و خصوصی')
@section('content')

<div class="card" style="background:#fffbe9;border-color:#e8d99a">
  <div class="card-b" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
    <span style="font-size:13px">👤 <strong>نمایش به عنوان:</strong></span>
    <form method="GET" style="display:flex;gap:8px">
      <select name="as" style="width:230px">
        @foreach($allPersonnel as $p)
          <option value="{{ $p->id }}" @selected($me->id == $p->id)>{{ $p->code }} — {{ $p->full_name }}</option>
        @endforeach
      </select>
      <button class="btn btn-sm btn-primary">تغییر کاربر</button>
    </form>
    <span style="font-size:12px;color:var(--muted)">(شبیه‌ساز کاربر جاری — با فعال‌سازی سیستم لاگین در فاز بعد، خودکار می‌شود)</span>
  </div>
</div>

<div class="grid g2" style="grid-template-columns: 380px 1fr">
  <div>
    @if($canCreateGroup ?? false)
    <div class="card">
      <div class="card-h">گروه جدید</div>
      <div class="card-b">
        <form method="POST" action="{{ route('chat.group.store') }}">
          @csrf
          <input type="hidden" name="as" value="{{ $me->id }}">
          <div style="display:grid;gap:10px">
            <div><label>نام گروه *</label><input name="name" placeholder="مثلاً: شیفت الف تولید" required></div>
            <div><label>توضیحات</label><input name="description"></div>
            <div>
              <label>اعضای گروه * (پرسنل دلخواه)</label>
              <div style="max-height:170px;overflow-y:auto;border:1px solid var(--border);border-radius:6px;padding:8px">
                @foreach($allPersonnel as $p)
                  @if($p->id !== $me->id)
                  <label style="display:flex;gap:8px;align-items:center;padding:4px;margin:0;font-weight:400;cursor:pointer">
                    <input type="checkbox" name="member_ids[]" value="{{ $p->id }}" style="width:auto"> {{ $p->full_name }}
                  </label>
                  @endif
                @endforeach
              </div>
            </div>
            <button class="btn btn-gold">ساخت گروه</button>
          </div>
        </form>
      </div>
    </div>
    @endif

    <div class="card">
      <div class="card-h">چت خصوصی جدید</div>
      <div class="card-b">
        <form method="POST" action="{{ route('chat.private.start') }}" style="display:flex;gap:8px">
          @csrf
          <input type="hidden" name="as" value="{{ $me->id }}">
          <select name="personnel_id" style="flex:1" required>
            @foreach($allPersonnel as $p)
              @if($p->id !== $me->id)<option value="{{ $p->id }}">{{ $p->full_name }}</option>@endif
            @endforeach
          </select>
          <button class="btn btn-primary">شروع گفتگو</button>
        </form>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-h">گفتگوهای من ({{ $rooms->count() }})</div>
    <div class="card-b" style="padding:0">
      <table>
        <tr><th>گفتگو</th><th>نوع</th><th>اعضا</th><th>آخرین پیام</th><th></th></tr>
        @forelse($rooms as $room)
        @php $last = $room->messages->first(); @endphp
        <tr>
          <td>
            <a href="{{ route('chat.show', ['room' => $room->id, 'as' => $me->id]) }}" style="color:var(--navy);font-weight:700">
              {{ $room->type === 'group' ? '👥 ' : '💬 ' }}{{ $room->displayName($me->id) }}
            </a>
          </td>
          <td><span class="badge {{ $room->type === 'group' ? 'b-blue' : 'b-gold' }}">{{ $room->type === 'group' ? 'گروه' : 'خصوصی' }}</span></td>
          <td>{{ $room->members->count() }} نفر</td>
          <td style="font-size:12px;color:var(--muted);max-width:240px">
            @if($last)
              {{ $last->is_deleted ? '(پیام حذف شده)' : Str::limit($last->body ?? '📎 پیوست', 50) }}
              <br><span style="font-size:10.5px">{{ \Morilog\Jalali\Jalalian::fromDateTime($last->created_at)->format('Y/m/d H:i') }}</span>
            @else — @endif
          </td>
          <td>
            <a class="btn btn-sm btn-outline" href="{{ route('chat.show', ['room' => $room->id, 'as' => $me->id]) }}">ورود به گفتگو</a>
          </td>
        </tr>
        @empty
        <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:30px">گفتگویی ندارید — گروه بسازید یا چت خصوصی شروع کنید</td></tr>
        @endforelse
      </table>
    </div>
  </div>
</div>
@endsection
