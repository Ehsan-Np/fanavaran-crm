<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Payslip extends Model {
    protected $guarded = [];
    public function personnel() { return $this->belongsTo(Personnel::class); }

    /** ریز قانونی حق اولاد (ماده ۸۶) — آرایه decode شده یا null */
    public function childAllowanceDetails(): ?array {
        if (!$this->child_allowance_details) return null;
        $d = json_decode($this->child_allowance_details, true);
        return is_array($d) ? $d : null;
    }

    public static function monthName(int $m): string {
        return ['','فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند'][$m] ?? '';
    }
}
