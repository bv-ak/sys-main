<?php

namespace App\Settings;

use Filament\Forms\Components\Toggle;

/**
 * 設定項目の定義
 *
 * 項目を増やすときは all() に1件追加する（マイグレーション不要）。
 * グループを増やすときは groups() にも追加する。
 *
 * グループ：
 *   label       : 画面のセクション名
 *   description : セクションの説明（省略可）
 *
 * 各項目：
 *   group     : groups() のキー
 *   type      : string / integer / boolean / json
 *   default   : DBに値がないときの初期値
 *   component : 入力欄（引数 $name を項目名として使う）
 */
class SettingDefinitions
{
    /**
     * グループ（画面のセクション）
     */
    public static function groups(): array
    {
        return [
            'security' => [
                'label' => 'セキュリティ',
                'description' => '管理画面へのログインに関する設定です。',
            ],
        ];
    }

    /**
     * 設定項目
     */
    public static function all(): array
    {
        return [
            'security.mfa_required' => [
                'group' => 'security',
                'type' => 'boolean',
                'default' => false, // メール送信の確認後にONにする
                'component' => fn (string $name) => Toggle::make($name)
                    ->label('2段階認証（メールコード）を全員必須にする')
                    ->helperText('ONの間は、2段階認証を設定していないユーザーはログイン後に設定画面へ進みます。OFFにすると、各ユーザーがプロフィール画面で任意に設定できます（設定済みのユーザーは引き続きコード入力が必要です）。'),
            ],
        ];
    }

    /**
     * 1項目の定義を取得
     */
    public static function get(string $key): ?array
    {
        return static::all()[$key] ?? null;
    }
}
