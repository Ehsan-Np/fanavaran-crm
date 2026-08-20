<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class MoneyRequest extends Model {
    protected $guarded = [];
    protected $casts = ['request_date' => 'date', 'paid_at' => 'datetime'];
    public function personnel() { return $this->belongsTo(Personnel::class); }
    public function payer() { return $this->belongsTo(Personnel::class, 'paid_by'); }
    public function approvals() {
        return $this->hasMany(RequestApproval::class, 'approvable_id')->where('approvable_type', 'money_request')->orderBy('step_order');
    }
    /** (v5.22) تاریخچه رویت درخواست */
    public function views() { return $this->hasMany(RequestView::class, 'viewable_id')->where('viewable_type', 'money_request')->orderByDesc('viewed_at'); }

    /** (v5.22) توکن عمومی فرم چاپی (بارکد اختصاصی) — خودترمیم برای رکوردهای قدیمی */
    public function ensureToken(): string
    {
        if (!$this->public_token) $this->forceFill(['public_token' => \Illuminate\Support\Str::random(48)])->saveQuietly();
        return $this->public_token;
    }
    public static function typeLabel(?string $t): string {
        return ['advance' => 'مساعده', 'loan' => 'وام'][$t] ?? ($t ?? '-');
    }
    public static function statusLabel(?string $s): string {
        return ['pending' => 'در انتظار شروع تایید', 'in_approval' => 'در گردش تایید',
                'approved' => 'تایید نهایی شد', 'rejected' => 'رد شد',
                'referred_finance' => 'ارجاع به حسابداری', 'paid' => '✓ واریز شد'][$s] ?? ($s ?? '-');
    }
}
