<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasLabel
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Operator = 'operator';
    case Viewer = 'viewer';

    /**
     * 画面表示用の日本語ラベル
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => '管理者',
            self::Manager => 'マネージャー',
            self::Operator => 'オペレーター',
            self::Viewer => '閲覧のみ',
        };
    }
}
