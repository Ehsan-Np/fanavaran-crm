<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class MessageTemplate extends Model {
    protected $guarded = [];
    public function render(array $vars): string {
        $body = $this->body;
        foreach ($vars as $k => $v) $body = str_replace('{' . $k . '}', (string)$v, $body);
        return $body;
    }
}
