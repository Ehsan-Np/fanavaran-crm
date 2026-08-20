<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** گزارش ذخیره‌شده گزارش‌ساز دلخواه */
class SavedReport extends Model {
    protected $guarded = [];
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function columnsArr(): array { return json_decode((string) $this->columns, true) ?: []; }
    public function filtersArr(): array { return json_decode((string) $this->filters, true) ?: []; }
}
