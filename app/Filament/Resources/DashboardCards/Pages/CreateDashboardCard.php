<?php

namespace App\Filament\Resources\DashboardCards\Pages;

use App\Filament\Resources\DashboardCards\DashboardCardResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDashboardCard extends CreateRecord
{
    protected static string $resource = DashboardCardResource::class;

    /**
     * 作成後は一覧へ戻る
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
