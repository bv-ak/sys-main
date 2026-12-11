<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\UserRole;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('名前')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('メールアドレス')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('role')
                    ->label('権限')
                    ->badge()
                    ->color(fn (?UserRole $state): string => match ($state) {
                        UserRole::Admin => 'danger',
                        UserRole::Manager => 'warning',
                        UserRole::Operator => 'success',
                        default => 'gray',
                    })
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('有効')
                    ->boolean()
                    ->sortable(),

                IconColumn::make('has_email_authentication')
                    ->label('2段階認証')
                    ->boolean() // 設定済み：緑の✓／未設定：赤の✗
                    ->sortable(),

                TextColumn::make('last_login_at')
                    ->label('最終ログイン')
                    ->dateTime('Y/m/d H:i')
                    ->placeholder('未ログイン')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('作成日')
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),

                TextColumn::make('deleted_at')
                    ->label('削除日')
                    ->dateTime('Y/m/d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('role')
                    ->label('権限')
                    ->options(UserRole::class),

                TernaryFilter::make('is_active')
                    ->label('有効／無効')
                    ->trueLabel('有効のみ')
                    ->falseLabel('無効のみ'),

                TrashedFilter::make()
                    ->label('削除済み'),
            ])
            ->recordActions([
                EditAction::make(),
                // 削除・復元の可否は UserPolicy で判定（自分自身は削除不可）
                DeleteAction::make(),
                RestoreAction::make(),
            ]);
    }
}
