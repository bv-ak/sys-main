<?php

namespace App\Filament\Resources\DashboardCards\Tables;

use App\Models\DashboardCard;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * ダッシュボードカード一覧（表示順の小さい順）
 */
class DashboardCardsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sort_order')
                    ->label('表示順')
                    ->sortable(),
                TextColumn::make('title')
                    ->label('タイトル')
                    ->searchable(),
                IconColumn::make('is_visible')
                    ->label('表示')
                    ->boolean(),
                IconColumn::make('has_image')
                    ->label('画像')
                    ->state(fn (DashboardCard $record): bool => filled($record->image_path))
                    ->boolean(),
                TextColumn::make('body')
                    ->label('本文')
                    ->limit(40)
                    ->color('gray'),
                TextColumn::make('user.name')
                    ->label('最終更新者')
                    ->placeholder('-'),
                TextColumn::make('updated_at')
                    ->label('最終更新')
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),
            ])
            ->defaultSort('sort_order')
            ->paginated(false)
            ->emptyStateHeading('カードはまだありません')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
