<?php

namespace App\Filament\Resources\FormLogs\Pages;

use App\Filament\Resources\FormLogs\FormLogResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;

class ListFormLogs extends ListRecords
{
    protected static string $resource = FormLogResource::class;

    // 一覧は列が多いため、画面の横幅いっぱいに表示する
    protected Width|string|null $maxContentWidth = Width::Full;

    // 閲覧専用のため、新規作成ボタンは出さない
    protected function getHeaderActions(): array
    {
        return [];
    }
}
