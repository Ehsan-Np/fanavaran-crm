<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** بودجه سرفصل معین — سقف ماهانه/سالانه + محاسبه انحراف */
class Budget extends Model
{
    protected $guarded = [];

    /** هزینه واقعی این سرفصل در دوره (از GL) */
    public function actual(): float
    {
        $acc = GlAccount::where('code', $this->gl_code)->first();
        if (!$acc) return 0;
        $q = GlLine::where('account_id', $acc->id)->whereHas('entry', function ($e) {
            $e->where('jdate', 'like', $this->year . '/%');
            if ($this->month) $e->where('jdate', 'like', sprintf('%04d/%02d', $this->year, $this->month) . '%');
        });
        return (float) $q->sum('debit') - (float) $q->sum('credit');
    }
}
