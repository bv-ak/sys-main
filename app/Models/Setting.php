<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * アプリ設定（キーバリュー型）
 * 値の取得・保存は App\Services\SettingService を使う
 */
class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'user_id',
    ];

    /**
     * 最終更新者
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
