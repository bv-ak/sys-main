<?php

namespace App\Filament\Resources\DashboardCards\Pages;

use App\Filament\Resources\DashboardCards\DashboardCardResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDashboardCards extends ListRecords
{
    protected static string $resource = DashboardCardResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('新規作成'),
        ];
    }
}
