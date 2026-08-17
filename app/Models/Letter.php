<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Letter extends Model {
    protected $guarded = [];
    protected $casts = ['date' => 'date', 'approved_at' => 'datetime'];
    public function letterhead() { return $this->belongsTo(Letterhead::class); }
    public function signature() { return $this->belongsTo(Signature::class); }
    public function creator() { return $this->belongsTo(Personnel::class, 'created_by_personnel'); }
    public function approver() { return $this->belongsTo(Personnel::class, 'approved_by'); }

    public static function nextNumber(int $jYear): string {
        $last = static::where('letter_no', 'like', $jYear . '/%')->orderByDesc('id')->first();
        $n = $last ? ((int)substr($last->letter_no, strlen($jYear) + 1)) + 1 : 1;
        return $jYear . '/' . str_pad($n, 3, '0', STR_PAD_LEFT);
    }

    public static function newToken(): string { return Str::random(48); }

    /** هش صحت‌سنجی: هر تغییری در متن، هش را باطل می‌کند */
    public function computeHash(): string {
        return hash('sha256', $this->letter_no . '|' . $this->subject . '|' . $this->body . '|' . $this->jdate . '|' . config('app.key'));
    }

    public static function statusLabel(?string $s): string {
        return ['draft' => 'پیش‌نویس', 'pending_approval' => 'در انتظار تایید مدیرعامل',
                'approved' => '✓ تایید شده', 'rejected' => 'رد شده'][$s] ?? ($s ?? '-');
    }
}
