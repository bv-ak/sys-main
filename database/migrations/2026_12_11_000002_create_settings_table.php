<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * アプリ設定（キーバリュー型）
     * 項目の定義（名称・入力ルール・初期値）は app/Settings/SettingDefinitions.php で管理し、
     * このテーブルには値のみを保存する。
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();                      // 設定キー（例：member_no.prefix）
            $table->text('value')->nullable();                         // 値（文字列で保存し、読み出し時に型変換）
            $table->string('type', 20)->default('string');             // string / integer / boolean / json
            $table->string('group', 50)->index();                      // 画面上のグループ（例：member_no）
            $table->foreignId('user_id')->nullable()                   // 最終更新者
                ->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
