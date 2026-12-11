<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('名前')
                    ->required()
                    ->maxLength(255),

                TextInput::make('email')
                    ->label('メールアドレス')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),

                Select::make('role')
                    ->label('権限')
                    ->options(UserRole::class)
                    ->default(UserRole::Viewer)
                    ->required()
                    // 自分自身の権限は変更不可（管理者不在を防ぐ）
                    ->disabled(fn (?User $record): bool => self::isSelf($record))
                    ->helperText(fn (?User $record): ?string => self::isSelf($record) ? '自分自身の権限は変更できません' : null),

                Toggle::make('is_active')
                    ->label('有効')
                    ->helperText('無効にするとログインできなくなります（一時ロック）')
                    ->default(true)
                    // 自分自身は無効化不可
                    ->disabled(fn (?User $record): bool => self::isSelf($record)),

                TextInput::make('password')
                    ->label('パスワード')
                    ->password()
                    ->revealable()
                    ->minLength(8)
                    ->maxLength(255)
                    // 新規作成時のみ必須。編集時は空欄なら変更しない
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText(fn (string $operation): ?string => $operation === 'edit' ? '変更する場合のみ入力してください' : null),

                TextInput::make('password_confirmation')
                    ->label('パスワード（確認）')
                    ->password()
                    ->revealable()
                    ->requiredWith('password')
                    ->same('password')
                    ->dehydrated(false),
            ])
            ->columns(2);
    }

    /**
     * 編集対象がログイン中の本人か
     */
    private static function isSelf(?User $record): bool
    {
        return $record !== null && $record->is(auth()->user());
    }
}
