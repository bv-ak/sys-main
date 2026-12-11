<?php

namespace App\Filament\Resources\FormLogs\Tables;

use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * フォームログ一覧（受信日時の新しい順）
 */
class FormLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('受信日時')
                    ->dateTime('Y/m/d H:i:s')
                    ->sortable(),
                TextColumn::make('sender_name')
                    ->label('送信者名')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('メールアドレス')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('subject')
                    ->label('件名')
                    ->placeholder('-')
                    ->limit(40)
                    ->searchable(),
                TextColumn::make('code')
                    ->label('コード')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('desired')
                    ->label('希望内容')
                    ->placeholder('-')
                    ->limit(30)
                    ->color('gray')
                    ->searchable(),
                TextColumn::make('url')
                    ->label('URL')
                    ->placeholder('-')
                    ->limit(40)
                    ->color('gray')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('ip')
                    ->label('IP')
                    ->placeholder('-')
                    ->searchable()
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Filter::make('created_at')
                    ->label('受信日')
                    ->schema([
                        DatePicker::make('from')->label('受信日（から）'),
                        DatePicker::make('until')->label('受信日（まで）'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date)))
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if ($data['from'] ?? null) {
                            $indicators[] = Indicator::make('受信日 ' . $data['from'] . ' から')->removeField('from');
                        }

                        if ($data['until'] ?? null) {
                            $indicators[] = Indicator::make('受信日 ' . $data['until'] . ' まで')->removeField('until');
                        }

                        return $indicators;
                    }),
            ])
            ->emptyStateHeading('フィット送信ログはまだありません')
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
