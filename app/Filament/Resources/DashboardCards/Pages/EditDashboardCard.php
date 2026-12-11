<?php

namespace App\Filament\Resources\DashboardCards\Pages;

use App\Filament\Resources\DashboardCards\DashboardCardResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDashboardCard extends EditRecord
{
    protected static string $resource = DashboardCardResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * 保存後は一覧へ戻る
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
