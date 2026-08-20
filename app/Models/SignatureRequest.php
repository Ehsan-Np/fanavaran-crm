<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SignatureRequest extends Model {
    protected $guarded = [];
    protected $casts = ['otp_expires_at' => 'datetime', 'signed_at' => 'datetime'];
    public function personnel() { return $this->belongsTo(Personnel::class); }

    public function signable() {
        return match ($this->signable_type) {
            'contract' => Contract::find($this->signable_id),
            'payslip' => Payslip::find($this->signable_id),
            'leave_request' => LeaveRequest::find($this->signable_id),
            'settlement', \App\Models\Settlement::class => \App\Models\Settlement::find($this->signable_id),
            'money_request', \App\Models\MoneyRequest::class => \App\Models\MoneyRequest::find($this->signable_id),
            default => null,
        };
    }

    public static function make(string $type, int $id, Personnel $p): self {
        return static::create([
            'signable_type' => $type, 'signable_id' => $id, 'personnel_id' => $p->id,
            'token' => Str::random(48), 'status' => 'pending',
        ]);
    }

    public function newOtp(): string {
        $code = (string)random_int(100000, 999999);
        $this->update(['otp_code' => $code, 'otp_expires_at' => now()->addMinutes(\App\Http\Controllers\SettingsController::otpMinutes()), 'otp_attempts' => 0]);
        return $code;
    }

    public static function typeLabel(?string $t): string {
        return [
            'contract' => 'قرارداد', 'payslip' => 'فیش حقوقی', 'leave_request' => 'درخواست مرخصی',
            'settlement' => 'فیش تسویه حساب', \App\Models\Settlement::class => 'فیش تسویه حساب',
            'money_request' => 'درخواست مساعده/وام', \App\Models\MoneyRequest::class => 'درخواست مساعده/وام',
        ][$t] ?? ($t ?? '-');
    }
}
