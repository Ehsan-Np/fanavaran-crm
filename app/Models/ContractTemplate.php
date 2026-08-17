<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ContractTemplate extends Model {
    protected $guarded = [];
    protected $casts = ['is_default' => 'boolean'];

    /** متغیرهای قابل استفاده در متن قرارداد */
    public static function variables(): array {
        return [
            '{نام_کامل}' => 'نام و نام خانوادگی',
            '{نام}' => 'نام', '{نام_خانوادگی}' => 'نام خانوادگی',
            '{نام_پدر}' => 'نام پدر', '{کد_ملی}' => 'کد ملی',
            '{شماره_شناسنامه}' => 'شماره شناسنامه',
            '{تاریخ_تولد}' => 'تاریخ تولد (شمسی)',
            '{وضعیت_تاهل}' => 'وضعیت تاهل', '{تعداد_فرزند}' => 'تعداد فرزند',
            '{شماره_تماس}' => 'شماره موبایل', '{آدرس}' => 'آدرس',
            '{سمت}' => 'عنوان شغلی', '{واحد}' => 'واحد سازمانی',
            '{کد_پرسنلی}' => 'کد پرسنلی',
            '{شماره_حساب}' => 'شماره حساب', '{بانک}' => 'نام بانک', '{شبا}' => 'شماره شبا',
            '{تاریخ_استخدام}' => 'تاریخ شروع به کار',
            '{تاریخ_امروز}' => 'تاریخ روز (شمسی)',
            '{شروع_قرارداد}' => 'تاریخ شروع قرارداد', '{پایان_قرارداد}' => 'تاریخ پایان قرارداد',
            '{مدت_قرارداد}' => 'مدت قرارداد (روز)', '{حقوق_ماهانه}' => 'حقوق ماهانه (ریال)',
            '{شماره_قرارداد}' => 'شماره قرارداد',
        ];
    }

    /** جایگذاری متغیرها با اطلاعات واقعی پرسنل */
    public static function render(string $body, Personnel $p, array $extra = []): string {
        $maritalMap = ['single'=>'مجرد','married'=>'متاهل','divorced'=>'جدا شده','widowed'=>'همسر فوت شده'];
        $j = fn($d) => $d ? \Morilog\Jalali\Jalalian::fromDateTime($d)->format('Y/m/d') : '.........';
        $vals = [
            '{نام_کامل}' => $p->full_name, '{نام}' => $p->first_name, '{نام_خانوادگی}' => $p->last_name,
            '{نام_پدر}' => $p->father_name ?: '.........', '{کد_ملی}' => $p->national_code,
            '{شماره_شناسنامه}' => $p->id_number ?: '.........',
            '{تاریخ_تولد}' => $j($p->birth_date),
            '{وضعیت_تاهل}' => $maritalMap[$p->marital_status] ?? '.........',
            '{تعداد_فرزند}' => (string)$p->children()->count(),
            '{شماره_تماس}' => $p->phone ?: '.........', '{آدرس}' => $p->address ?: '.........',
            '{سمت}' => $p->jobTitle->name ?? '.........', '{واحد}' => $p->department->name ?? '.........',
            '{کد_پرسنلی}' => $p->code,
            '{شماره_حساب}' => $p->bank_account ?: '.........', '{بانک}' => $p->bank_name ?: '.........',
            '{شبا}' => $p->iban ?: '.........',
            '{تاریخ_استخدام}' => $j($p->hire_date),
            '{تاریخ_امروز}' => \Morilog\Jalali\Jalalian::now()->format('Y/m/d'),
        ];
        $all = array_merge($vals, $extra);
        return str_replace(array_keys($all), array_values($all), $body);
    }
}
