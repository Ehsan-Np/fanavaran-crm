<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** رخداد تغییر وضعیت چک — تاریخچه کامل */
class ChequeEvent extends Model {
    protected $guarded = [];
    public function cheque() { return $this->belongsTo(Cheque::class); }
    public function user() { return $this->belongsTo(User::class, 'by_user'); }
}
