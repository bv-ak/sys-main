<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ダッシュボードの自由表示カード（お知らせ・機能紹介など）
     */
    public function up(): void
    {
        Schema::create('dashboard_cards', function (Blueprint $table) {
            $table->id();
            $table->string('title', 50);                                // タイトル
            $table->text('body');                                       // 本文（改行・空白をそのまま保存）
            $table->string('image_path')->nullable();                   // 画像（public ディスク上のパス）
            $table->boolean('is_visible')->default(true);               // ダッシュボードに表示する
            $table->unsignedInteger('sort_order')->default(0)->index(); // 表示順（小さい順）
            $table->foreignId('user_id')->nullable()                    // 最終更新者
                ->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_cards');
    }
};
