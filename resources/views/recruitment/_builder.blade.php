{{-- فرم‌ساز پیشرفته — کامپوننت مشترک (نیاز به متغیر jsVar برای نام state) --}}
<div id="{{ $builderId }}" class="builder">
  <div style="display:flex;gap:8px;align-items:center;margin-bottom:10px;flex-wrap:wrap">
    <strong style="font-size:13px">🧩 فرم‌ساز فیلدهای رزومه</strong>
    <button type="button" class="btn btn-sm btn-primary" onclick="B_{{ $builderId }}.add()">+ افزودن فیلد</button>
    <span style="font-size:11px;color:var(--muted)">فیلدها را بکشید و مرتب کنید ↑↓ — انواع: متن، عدد، لیست، چندانتخابی، تاریخ شمسی، فایل، امتیاز...</span>
  </div>
  <div id="{{ $builderId }}_list" style="display:grid;gap:8px"></div>
  <input type="hidden" name="form_schema" id="{{ $builderId }}_json">
</div>

<script>
(function(){
  const types = @json(\App\Models\JobPosition::FIELD_TYPES);
  const needOptions = ['select','radio','checkbox'];
  let fields = @json($schema ?? []);
  const list = document.getElementById('{{ $builderId }}_list');
  const jsonInput = document.getElementById('{{ $builderId }}_json');

  function esc(s){ const d=document.createElement('div'); d.textContent=s??''; return d.innerHTML; }

  function render(){
    list.innerHTML = '';
    fields.forEach((f, idx) => {
      const box = document.createElement('div');
      box.style.cssText = 'border:1px solid #e2e8f0;border-radius:8px;padding:10px;background:#fafcff';
      box.innerHTML = `
        <div style="display:grid;grid-template-columns:30px 2fr 1.2fr 1.2fr 90px 110px;gap:6px;align-items:end">
          <div style="display:grid;gap:2px">
            <button type="button" class="btn btn-sm btn-outline" style="padding:1px 6px" onclick="B_{{ $builderId }}.move(${idx},-1)">↑</button>
            <button type="button" class="btn btn-sm btn-outline" style="padding:1px 6px" onclick="B_{{ $builderId }}.move(${idx},1)">↓</button>
          </div>
          <div><label style="font-size:11px">عنوان فیلد *</label><input value="${esc(f.label)}" onchange="B_{{ $builderId }}.set(${idx},'label',this.value)"></div>
          <div><label style="font-size:11px">نوع</label>
            <select onchange="B_{{ $builderId }}.set(${idx},'type',this.value)">
              ${Object.entries(types).map(([k,v]) => `<option value="${k}" ${f.type===k?'selected':''}>${v}</option>`).join('')}
            </select></div>
          <div><label style="font-size:11px">بخش (گروه‌بندی)</label><input value="${esc(f.section)}" placeholder="مثلاً: تخصصی" onchange="B_{{ $builderId }}.set(${idx},'section',this.value)"></div>
          <div><label style="font-size:11px;display:flex;gap:4px;align-items:center"><input type="checkbox" ${f.required?'checked':''} style="width:auto" onchange="B_{{ $builderId }}.set(${idx},'required',this.checked)"> الزامی</label></div>
          <div><button type="button" class="btn btn-sm btn-danger" onclick="B_{{ $builderId }}.del(${idx})">حذف فیلد</button></div>
        </div>
        ${needOptions.includes(f.type) ? `
          <div style="margin-top:6px"><label style="font-size:11px">گزینه‌ها (با ; جدا کنید)</label>
          <input value="${esc((f.options||[]).join('; '))}" placeholder="گزینه ۱; گزینه ۲; گزینه ۳" onchange="B_{{ $builderId }}.set(${idx},'options',this.value.split(';').map(s=>s.trim()).filter(Boolean))"></div>` : ''}
        <div style="margin-top:6px"><label style="font-size:11px">راهنما / placeholder</label>
        <input value="${esc(f.placeholder)}" onchange="B_{{ $builderId }}.set(${idx},'placeholder',this.value)"></div>`;
      list.appendChild(box);
    });
    jsonInput.value = JSON.stringify(fields);
  }

  window['B_{{ $builderId }}'] = {
    add(){ fields.push({key:'f'+Date.now(), label:'', type:'text', required:false, options:[], placeholder:'', section:''}); render(); },
    del(i){ if(confirm('حذف این فیلد؟')){ fields.splice(i,1); render(); } },
    set(i,k,v){ fields[i][k]=v; jsonInput.value = JSON.stringify(fields); if(k==='type') render(); },
    move(i,d){ const j=i+d; if(j<0||j>=fields.length)return; [fields[i],fields[j]]=[fields[j],fields[i]]; render(); },
  };
  render();
})();
</script>
