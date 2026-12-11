<?php

namespace App\Filament\Resources\FormLogs\Pages;

use App\Filament\Resources\FormLogs\FormLogResource;
use Filament\Resources\Pages\ViewRecord;

class ViewFormLog extends ViewRecord
{
    protected static string $resource = FormLogResource::class;

    // 閲覧専用のため、編集・削除ボタンは出さない
    protected function getHeaderActions(): array
    {
        return [];
    }
}
