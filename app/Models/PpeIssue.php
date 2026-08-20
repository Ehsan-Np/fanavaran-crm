<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** تحویل تجهیزات حفاظت فردی (PPE) به پرسنل */
class PpeIssue extends Model {
    protected $guarded = [];
    public function personnel() { return $this->belongsTo(Personnel::class); }
}
