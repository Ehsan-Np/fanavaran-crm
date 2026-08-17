<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class EmploymentRecord extends Model {
    protected $guarded = [];
    protected $casts = ['start_date' => 'date', 'end_date' => 'date'];
    public function personnel() { return $this->belongsTo(Personnel::class); }
    public static function endTypeLabel(?string $t): string {
        return ['resigned'=>'ترک کار','fired'=>'اخراج','retired'=>'بازنشستگی','contract_end'=>'پایان قرارداد'][$t] ?? '—';
    }
}
