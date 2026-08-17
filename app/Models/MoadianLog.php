<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** لاگ کامل تبادل با سامانه مودیان (برای پیگیری و رفع خطا) */
class MoadianLog extends Model
{
    protected $guarded = [];
    protected $casts = ['success' => 'boolean', 'simulated' => 'boolean'];

    public function invoice() { return $this->belongsTo(MoadianInvoice::class, 'invoice_id'); }

    public const ACTIONS = [
        'nonce'        => 'دریافت چالش تصادفی (nonce)',
        'server-info'  => 'دریافت اطلاعات سرور و کلید عمومی',
        'fiscal-info'  => 'استعلام اطلاعات حافظه مالیاتی',
        'send'         => 'ارسال صورتحساب',
        'inquiry'      => 'استعلام وضعیت',
        'test'         => 'آزمون اتصال',
    ];

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }
}
