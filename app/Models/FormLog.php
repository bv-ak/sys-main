<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 外部フォームから API で受信したログ（閲覧専用）
 */
class FormLog extends Model
{
    protected $fillable = [
        'sender_name',
        'email',
        'url',
        'subject',
        'code',
        'desired',
        'ip',
        'remote_ip',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }
}
