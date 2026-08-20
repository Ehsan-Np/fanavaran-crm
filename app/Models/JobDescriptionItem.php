<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** بند وظیفه — یک ردیف از سند شرح وظایف */
class JobDescriptionItem extends Model
{
    protected $guarded = [];
    public function jobDescription() { return $this->belongsTo(JobDescription::class); }
}
