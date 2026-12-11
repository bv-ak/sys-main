<?php

namespace App\Filament\Resources\DashboardCards;

use App\Filament\Resources\DashboardCards\Pages\CreateDashboardCard;
use App\Filament\Resources\DashboardCards\Pages\EditDashboardCard;
use App\Filament\Resources\DashboardCards\Pages\ListDashboardCards;
use App\Filament\Resources\DashboardCards\Schemas\DashboardCardForm;
use App\Filament\Resources\DashboardCards\Tables\DashboardCardsTable;
use App\Models\DashboardCard;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * ダッシュボードカード（ダッシュボードに表示する自由表示カード・管理者とマネージャーのみ）
 * 権限は App\Policies\DashboardCardPolicy
 */
class DashboardCardResource extends Resource
{
    protected static ?string $model = DashboardCard::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = '管理';

    protected static ?string $modelLabel = 'ダッシュボードカード';

    protected static ?string $pluralModelLabel = 'ダッシュボードカード';

    protected static ?string $navigationLabel = 'ダッシュボードカード';

    protected static ?int $navigationSort = 98; // 「システム設定」(99) の上

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return DashboardCardForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DashboardCardsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDashboardCards::route('/'),
            'create' => CreateDashboardCard::route('/create'),
            'edit' => EditDashboardCard::route('/{record}/edit'),
        ];
    }
}
