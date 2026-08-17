@extends('layouts.app')
@section('title', 'قالب‌های قرارداد')
@section('content')

<style>
  .editor-toolbar { display:flex; gap:4px; flex-wrap:wrap; padding:8px; background:#f8fafc; border:1px solid var(--border); border-radius:8px 8px 0 0; }
  .editor-toolbar button { padding:6px 11px; border:1px solid var(--border); background:#fff; border-radius:5px; cursor:pointer; font-family:inherit; font-size:13px; }
  .editor-body { min-height:400px; max-height:560px; overflow-y:auto; padding:22px 28px; border:1px solid var(--border); border-top:none; border-radius:0 0 8px 8px; background:#fff; line-height:2.2; font-size:14px; }
  .editor-body:focus { outline:2px solid rgba(30,58,95,.25); }
  .editor-body h4 { color:var(--navy); margin:12px 0 6px; }
  .editor-body p { margin-bottom:8px; text-align:justify; }
  .var-chip { display:inline-block; background:#e8f0fb; color:var(--navy); border:1px solid #b8d4f0; border-radius:14px; padding:3px 11px; font-size:11.5px; cursor:pointer; margin:2px; }
  .var-chip:hover { background:var(--navy); color:#fff; }
</style>

<div class="grid g2" style="grid-template-columns: 1fr 300px">
  <div class="card">
    <div class="card-h">✍️ ویرایشگر قالب قرارداد</div>
    <div class="card-b">
      <form method="POST" action="{{ route('contracts.templates.store') }}" id="tplForm">
        @csrf
        <input type="hidden" name="template_id" id="tplId">
        <div style="display:flex;gap:10px;margin-bottom:10px;align-items:flex-end">
          <div style="flex:1"><label>نام قالب *</label><input name="name" id="tplName" placeholder="قرارداد کار با مدت موقت" required></div>
          <label style="display:flex;gap:6px;align-items:center;margin:0;font-weight:400;white-space:nowrap">
            <input type="checkbox" name="is_default" id="tplDefault" value="1" style="width:auto"> قالب پیش‌فرض ⭐
          </label>
        </div>
        <div class="editor-toolbar">
          <button type="button" onclick="fmt('bold')"><b>B</b></button>
          <button type="button" onclick="fmt('italic')"><i>I</i></button>
          <button type="button" onclick="fmt('underline')"><u>U</u></button>
          <button type="button" onclick="fmt('formatBlock','h2')">عنوان</button>
          <button type="button" onclick="fmt('formatBlock','h4')">ماده</button>
          <button type="button" onclick="fmt('formatBlock','p')">متن</button>
          <button type="button" onclick="fmt('insertUnorderedList')">• لیست</button>
          <button type="button" onclick="fmt('justifyCenter')">وسط</button>
          <button type="button" onclick="fmt('justifyFull')">تراز</button>
          <button type="button" onclick="fmt('removeFormat')">پاک‌سازی</button>
          <button type="button" onclick="fmt('undo')">↩</button>
        </div>
        <div class="editor-body" id="editor" contenteditable="true"><p>متن قالب را بنویسید و متغیرها را از ستون کنار درج کنید...</p></div>
        <textarea name="body" id="bodyField" style="display:none"></textarea>
        <button class="btn btn-gold" style="margin-top:12px">💾 ذخیره قالب</button>
        <button type="button" class="btn btn-outline" onclick="newTpl()">+ قالب جدید</button>
      </form>
    </div>
  </div>

  <div>
    <div class="card" style="align-self:flex-start">
      <div class="card-h">قالب‌های موجود ({{ $templates->count() }})</div>
      <div class="card-b">
        @forelse($templates as $tpl)
        <div style="border:1px solid var(--border);border-radius:6px;padding:9px 12px;margin-bottom:8px;font-size:13px;display:flex;justify-content:space-between;align-items:center">
          <span>{{ $tpl->is_default ? '⭐ ' : '' }}{{ $tpl->name }}</span>
          <span style="white-space:nowrap">
            <button class="btn btn-sm btn-outline" onclick='editTpl(@json($tpl->only(["id","name","is_default"])), {{ json_encode($tpl->body) }})'>ویرایش</button>
            <form method="POST" action="{{ route('contracts.templates.destroy', $tpl) }}" style="display:inline" onsubmit="return confirm('حذف قالب؟')">
              @csrf @method('DELETE')<button class="btn btn-sm btn-danger">✕</button>
            </form>
          </span>
        </div>
        @empty
        <div style="color:var(--muted);text-align:center;padding:14px">قالبی نیست</div>
        @endforelse
      </div>
    </div>

    <div class="card">
      <div class="card-h">🏷 متغیرها (کلیک = درج)</div>
      <div class="card-b" style="max-height:340px;overflow-y:auto">
        @foreach($variables as $var => $label)
          <span class="var-chip" onclick="insertVar('{{ $var }}')" title="{{ $label }}">{{ $var }}</span>
        @endforeach
        <div style="font-size:11.5px;color:var(--muted);margin-top:8px">هنگام ساخت قرارداد برای هر پرسنل، این متغیرها خودکار با اطلاعات واقعی او (نام، کد ملی، سمت، حساب و...) جایگزین می‌شوند.</div>
      </div>
    </div>
  </div>
</div>

<script>
const editor = document.getElementById('editor');
function fmt(cmd, val) { editor.focus(); document.execCommand(cmd, false, val || null); }
function insertVar(v) { editor.focus(); document.execCommand('insertText', false, v); }
document.getElementById('tplForm').addEventListener('submit', () => {
  document.getElementById('bodyField').value = editor.innerHTML;
});
function editTpl(meta, body) {
  document.getElementById('tplId').value = meta.id;
  document.getElementById('tplName').value = meta.name;
  document.getElementById('tplDefault').checked = !!meta.is_default;
  editor.innerHTML = body;
  window.scrollTo({top: 0, behavior: 'smooth'});
}
function newTpl() {
  document.getElementById('tplId').value = '';
  document.getElementById('tplName').value = '';
  document.getElementById('tplDefault').checked = false;
  editor.innerHTML = '<p></p>';
}
</script>
@endsection
