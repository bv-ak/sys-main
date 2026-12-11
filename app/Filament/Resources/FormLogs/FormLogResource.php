<?php

namespace App\Filament\Resources\FormLogs;

use App\Filament\Resources\FormLogs\Pages\ListFormLogs;
use App\Filament\Resources\FormLogs\Pages\ViewFormLog;
use App\Filament\Resources\FormLogs\Schemas\FormLogInfolist;
use App\Filament\Resources\FormLogs\Tables\FormLogsTable;
use App\Models\FormLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * フォームログ（外部フォームから API で受信したログ・閲覧専用）
 * 権限は App\Policies\FormLogPolicy（管理者・マネージャー・オペレーター）
 */
class FormLogResource extends Resource
{
    protected static ?string $model = FormLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?string $modelLabel = 'フィット送信ログ';

    protected static ?string $pluralModelLabel = 'フィット送信ログ';

    protected static ?string $navigationLabel = 'フィット送信ログ';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'subject';

    public static function infolist(Schema $schema): Schema
    {
        return FormLogInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FormLogsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFormLogs::route('/'),
            'view' => ViewFormLog::route('/{record}'),
        ];
    }
}
