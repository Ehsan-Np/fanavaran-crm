<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** پاداش/کسور دستی صورتحساب صیاد و راننده */
class PartyAdjustment extends Model
{
    protected $guarded = [];

    public function kindLabel(): string
    {
        return $this->kind === 'bonus' ? 'پاداش' : 'کسر';
    }
}
