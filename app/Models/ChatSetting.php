<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ChatSetting extends Model {
    protected $guarded = [];
    protected $casts = ['voice_enabled' => 'boolean'];
    public static function get(): self {
        return static::first() ?? static::create([
            'allowed_image_ext' => 'jpg,jpeg,png,webp,gif',
            'allowed_audio_ext' => 'mp3,ogg,m4a,wav,aac,opus,webm',
            'allowed_video_ext' => 'mp4,webm,mov,3gp',
            'allowed_file_ext' => 'pdf,doc,docx,xls,xlsx,ppt,pptx,zip,rar,txt,csv',
        ]);
    }
    public function extFor(string $kind): array {
        $map = ['image'=>'allowed_image_ext','audio'=>'allowed_audio_ext','video'=>'allowed_video_ext','file'=>'allowed_file_ext'];
        return array_filter(array_map('trim', explode(',', strtolower((string)$this->{$map[$kind] ?? 'allowed_file_ext'}))));
    }
    public function maxKbFor(string $kind): int {
        $map = ['image'=>'max_image_kb','audio'=>'max_audio_kb','video'=>'max_video_kb','file'=>'max_file_kb'];
        $col = $map[$kind] ?? 'max_file_kb';
        return (int)$this->{$col};
    }
}
