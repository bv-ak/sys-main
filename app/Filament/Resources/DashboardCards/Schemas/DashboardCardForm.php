<?php

namespace App\Filament\Resources\DashboardCards\Schemas;

use App\Models\DashboardCard;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * ダッシュボードカードの登録・編集フォーム
 */
class DashboardCardForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('カードの内容')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title')
                            ->label('タイトル')
                            ->placeholder('例：お知らせ、機能紹介')
                            ->required()
                            ->maxLength(50),
                        TextInput::make('sort_order')
                            ->label('表示順')
                            ->helperText('小さい順に上から表示します')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->required()
                            ->default(fn (): int => (int) DashboardCard::max('sort_order') + 1),
                        Toggle::make('is_visible')
                            ->label('ダッシュボードに表示する')
                            ->helperText('OFFにすると、内容を残したまま非表示にできます')
                            ->default(true)
                            ->columnSpanFull(),
                        FileUpload::make('image_path')
                            ->label('画像')
                            ->helperText('任意・1枚まで（jpg / png / webp / gif、5MBまで）。タイトルの下、本文の上に横幅に合わせて表示します')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                            ->maxSize(5120) // KB
                            ->disk(DashboardCard::IMAGE_DISK)
                            ->directory(DashboardCard::IMAGE_DIRECTORY)
                            ->visibility('public')
                            ->columnSpanFull(),
                        Textarea::make('body')
                            ->label('本文')
                            ->helperText('2000文字以内。改行・空白行・スペースは入力どおりに表示します。https:// で始まるURLは自動でリンクになります（HTMLタグは使えません）')
                            ->required()
                            ->maxLength(2000)
                            ->rows(10)
                            ->autosize()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
