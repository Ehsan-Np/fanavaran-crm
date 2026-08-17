<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Contract extends Model {
    protected $guarded = [];
    protected $casts = ['start_date' => 'date', 'end_date' => 'date'];
    public function personnel() { return $this->belongsTo(Personnel::class); }
    public function guarantors() { return $this->hasMany(ContractGuarantor::class); }
    public function signatureRequests() { return $this->morphSignatures(); }
    public function morphSignatures() { return SignatureRequest::where('signable_type', 'contract')->where('signable_id', $this->id); }
    public static function statusLabel(?string $s): string {
        return ['draft'=>'پیش‌نویس','sent'=>'ارسال شده','signed'=>'امضا شده','rejected'=>'رد شده','expired'=>'منقضی'][$s] ?? ($s ?? '-');
    }
}
