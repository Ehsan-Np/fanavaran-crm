<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Todo extends Model {
    protected $guarded = [];
    protected $casts = ['due_date'=>'date','is_done'=>'boolean','done_at'=>'datetime',
        'remind'=>'boolean','remind_at'=>'datetime','reminded_at'=>'datetime','remind_channels'=>'array'];
    public function personnel() { return $this->belongsTo(Personnel::class); }
    public function items() { return $this->hasMany(TodoItem::class)->orderBy('sort'); }

    public function progress(): array {
        $total = $this->items->count();
        $done = $this->items->where('is_done', true)->count();
        return ['total' => $total, 'done' => $done, 'pct' => $total ? round($done / $total * 100) : ($this->is_done ? 100 : 0)];
    }
    public static function priorityLabel(?string $p): string {
        return ['low'=>'کم','normal'=>'عادی','high'=>'مهم','urgent'=>'فوری'][$p] ?? ($p ?? '-');
    }
    public static function categories(): array {
        return ['کاری','شخصی','پیگیری','خرید','جلسه','تعمیرات','تماس','متفرقه'];
    }
}
