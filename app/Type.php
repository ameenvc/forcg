<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Type extends Model
{
     protected $fillable = [
        'name',
        'text_color',
        'background_color',
        'details',
        'order',
         'is_manage_workflow'
    ];
    public function chipColors(): array
    {
        $fallback = [
            1 => ['#af1e1e', '#f8d4d4'],
            2 => ['#805219', '#ffebcc'],
            3 => ['#176044', '#e0edcf'],
        ][$this->order] ?? ['#334b71', '#eaf0fb'];

        return [
            'text' => self::safeColor($this->text_color, $fallback[0]),
            'background' => self::safeColor($this->background_color, $fallback[1]),
        ];
    }

    private static function safeColor($value, string $fallback): string
    {
        return preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/iD', (string) $value) ? $value : $fallback;
    }
}
