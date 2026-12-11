<?php

namespace App\Filament\Resources\FormLogs\Schemas;

use App\Models\FormLog;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * フォームログ詳細
 */
class FormLogInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('受信内容')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('受信日時')
                            ->dateTime('Y/m/d H:i:s'),
                        TextEntry::make('code')
                            ->label('コード')
                            ->placeholder('-'),
                        TextEntry::make('sender_name')
                            ->label('送信者名')
                            ->placeholder('-'),
                        TextEntry::make('email')
                            ->label('メールアドレス')
                            ->placeholder('-')
                            ->copyable(),
                        TextEntry::make('subject')
                            ->label('件名')
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('url')
                            ->label('URL')
                            ->placeholder('-')
                            ->copyable()
                            ->columnSpanFull(),
                        TextEntry::make('desired')
                            ->label('希望内容')
                            ->placeholder('-')
                            ->formatStateUsing(fn (?string $state): string => nl2br(e($state)))
                            ->html()
                            ->columnSpanFull(),
                    ]),
                Section::make('送信元')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('ip')
                            ->label('IP（フォーム利用者）')
                            ->placeholder('-'),
                        TextEntry::make('remote_ip')
                            ->label('IP（送信元サーバー）')
                            ->placeholder('-'),
                    ]),
                Section::make('受信データ全体')
                    ->collapsed()
                    ->schema([
                        TextEntry::make('payload')
                            ->hiddenLabel()
                            ->state(fn (FormLog $record): string => '<pre style="white-space: pre-wrap; word-break: break-all;">'
                                . e(json_encode($record->payload ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
                                . '</pre>')
                            ->html(),
                    ]),
            ]);
    }
}
