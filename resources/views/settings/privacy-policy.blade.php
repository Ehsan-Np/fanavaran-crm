<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<title>سیاست‌نامه حریم خصوصی و تعهدنامه محرمانگی</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; font-family:Vazirmatn,Tahoma,sans-serif; }
  @page { size:A4 portrait; margin:0; }
  body { background:#e2e8f0; }
  .sheet { width:210mm; min-height:297mm; background:#fff; margin:8px auto; padding:18mm 16mm; font-size:12.5px; line-height:2.1; }
  .head { border-bottom:2.5px solid #1e3a5f; padding-bottom:3mm; margin-bottom:5mm; display:flex; justify-content:space-between; align-items:center; }
  h1 { font-size:15px; color:#1e3a5f; }
  h2 { font-size:14px; color:#1e3a5f; margin:5mm 0 2mm; }
  ul { padding-right:6mm; } li { margin-bottom:1.5mm; }
  .toolbar { text-align:center; padding:10px; }
  .toolbar button { padding:10px 26px; font-family:inherit; font-size:14px; font-weight:700; border:none; border-radius:8px; background:#c9a227; cursor:pointer; }
  .sign { margin-top:10mm; display:flex; justify-content:space-between; }
  .sign div { text-align:center; font-size:12px; }
  .box { background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:3mm 4mm; margin:3mm 0; }
  @media print { body { background:#fff; } .toolbar { display:none; } .sheet { margin:0; } }
</style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">🖨 چاپ سیاست‌نامه و تعهدنامه</button></div>
<div class="sheet">
  <div class="head">
    <h1>{{ \App\Services\Branding::get('company_name') }} — سیاست‌نامه حریم خصوصی سامانه CRM و تعهدنامه محرمانگی کاربران</h1>
    <div style="font-size:11px">تاریخ: {{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}</div>
  </div>

  <h2>الف) سیاست‌نامه حریم خصوصی (اطلاع‌رسانی به کلیه پرسنل)</h2>
  <ul>
    <li>سامانه CRM شرکت برای مدیریت امور اداری، حقوق و دستمزد، حضور و غیاب و ارتباطات کاری، داده‌های زیر را نگهداری می‌کند: مشخصات هویتی، اطلاعات تماس و بانکی، سوابق کاری/بیمه‌ای، رکوردهای حضور و غیاب، فیش‌های حقوقی، مکاتبات اداری و پیام‌های چت سازمانی.</li>
    <li><strong>موقعیت جغرافیایی (GPS):</strong> صرفاً در لحظه ثبت ورود/خروج توسط خود پرسنل و فقط برای حضور و غیاب ذخیره می‌شود؛ هیچ ردیابی مستمری انجام نمی‌شود. ثبت اولین تردد منوط به اعلام رضایت در سامانه است.</li>
    <li><strong>چت سازمانی:</strong> ابزار کاری است؛ پیام‌های حذف‌شده برای اهداف اداری در سامانه باقی می‌مانند. از تبادل اطلاعات کاملاً خصوصی در آن خودداری کنید.</li>
    <li>داده‌ها فقط روی سرور داخل ایران نگهداری می‌شوند و دسترسی به هر بخش بر اساس نقش سازمانی محدود است. هر دانلود/خروجی داده در سامانه ثبت (لاگ) می‌شود.</li>
    <li>هر پرسنل حق دارد از اطلاعات ثبت‌شده خود مطلع شود و درخواست اصلاح دهد (از طریق واحد نیروی انسانی).</li>
  </ul>

  <h2>ب) تعهدنامه محرمانگی — ویژه کاربران دارای دسترسی (نیروی انسانی/مالی/مدیران)</h2>
  <div class="box">
  اینجانب .................................................. به شماره ملی .............................. که به‌واسطه نقش سازمانی خود به داده‌های پرسنلی، مالی یا ارتباطی سامانه CRM دسترسی دارم، متعهد می‌شوم:
  </div>
  <ul>
    <li>از اطلاعات صرفاً در حدود وظایف شغلی استفاده کنم و از افشا، انتشار یا در دسترس قرار دادن آن برای هر شخص فاقد صلاحیت — حتی پس از قطع همکاری — خودداری نمایم. <strong>(انتشار اسرار دیگران بدون رضایت، طبق ماده ۱۷ قانون جرایم رایانه‌ای جرم و مستوجب حبس یا جزای نقدی است.)</strong></li>
    <li>نام کاربری و رمز عبور خود را در اختیار دیگری قرار ندهم و در صورت احتمال لو رفتن، فوراً به مدیر سامانه اطلاع دهم. (مسئولیت هر عملیات با حساب کاربری اینجانب، با خود من است.)</li>
    <li>از تهیه کپی، عکس یا خروجی از داده‌ها خارج از روال اداری خودداری کنم؛ می‌دانم کلیه دانلودها در سامانه ثبت می‌شود.</li>
    <li>تصاویر امضا و اثر انگشت پرسنل را فقط برای مهر خودکار اسناد سازمانی به‌کار برم.</li>
    <li>در صورت مشاهده هرگونه دسترسی غیرمجاز یا نشت داده، بلافاصله گزارش دهم.</li>
  </ul>

  <div class="sign">
    <div>نام و امضای متعهد<br><br><br>____________________</div>
    <div>تاریخ<br><br><br>____________________</div>
    <div>مدیر سامانه / نیروی انسانی<br><br><br>____________________</div>
  </div>

  <div style="font-size:10px;color:#64748b;margin-top:6mm;border-top:1px dashed #cbd5e1;padding-top:2mm">
    مبانی: ماده ۱۷ قانون جرایم رایانه‌ای (افشای اسرار)، اصل ۲۵ قانون اساسی، منشور حقوق شهروندی (حق حریم خصوصی)، ماده ۶۴۸ قانون مجازات اسلامی (افشای اسرار شغلی) و قانون تجارت الکترونیکی (حفاظت داده پیام‌های شخصی).
  </div>
</div>
</body>
</html>
