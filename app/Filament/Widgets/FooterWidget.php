<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;

/**
 * ダッシュボードのフッター（一番下・横幅いっぱい）
 * 表示内容は .env の APP_COPYRIGHT / APP_VERSION（config/app.php 経由）
 */
class FooterWidget extends Widget
{
    protected string $view = 'filament.widgets.footer';

    protected int|string|array $columnSpan = 'full'; // 横幅いっぱい

    protected static ?int $sort = 200; // ダッシュボードカード(150)より下（一番下）

    public function getCopyright(): string
    {
        return (string) config('app.copyright');
    }

    public function getVersion(): string
    {
        return (string) config('app.version');
    }
}
