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

    /** زنجیره مکاتبات: نامه مرجع (عطف/پیرو/پاسخ) */
    public function refLetter() { return $this->belongsTo(self::class, 'ref_letter_id'); }
    public function chainChildren() { return $this->hasMany(self::class, 'ref_letter_id'); }
    /** امضاکننده دوم */
    public function signature2() { return $this->belongsTo(Signature::class, 'signature2_id'); }

    public static function nextNumber(int $jYear): string {
        $last = static::where('letter_no', 'like', $jYear . '/%')->orderByDesc('id')->first();
        $n = $last ? ((int)substr($last->letter_no, strlen($jYear) + 1)) + 1 : 1;
        return $jYear . '/' . str_pad($n, 3, '0', STR_PAD_LEFT);
    }

    /** شماره وارده بعدی دبیرخانه: و-1405-0001 */
    public static function nextIncomingNumber(int $jYear): string {
        $prefix = 'و-' . $jYear . '-';
        $last = static::where('incoming_no', 'like', $prefix . '%')->orderByDesc('id')->first();
        $n = $last ? ((int)substr($last->incoming_no, strlen($prefix))) + 1 : 1;
        return $prefix . str_pad($n, 4, '0', STR_PAD_LEFT);
    }

    /** نام طرف مکاتبه از دفترچه (مشتری/تامین‌کننده/شرکت همکار) */
    public function partyName(): ?string {
        return match ($this->party_type) {
            'customer' => Customer::find($this->party_id)?->name,
            'supplier' => Supplier::find($this->party_id)?->name,
            'partner'  => class_exists(PartnerCompany::class) ? PartnerCompany::find($this->party_id)?->name : null,
            default => null,
        };
    }

    public function refTypeLabel(): ?string {
        return ['reply' => 'پاسخ به', 'atf' => 'عطف به', 'peyro' => 'پیرو'][$this->ref_type] ?? null;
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
