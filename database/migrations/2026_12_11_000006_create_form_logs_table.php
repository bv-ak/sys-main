<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 外部フォームから API で受信したログ
     */
    public function up(): void
    {
        Schema::create('form_logs', function (Blueprint $table) {
            $table->id();
            $table->string('sender_name')->nullable();       // 送信者名
            $table->string('email')->nullable();             // メールアドレス
            $table->text('url')->nullable();                 // 送信元ページURL
            $table->string('subject')->nullable();           // 件名
            $table->string('code')->nullable();              // コード
            $table->text('desired')->nullable();             // 希望内容
            $table->string('ip', 45)->nullable()->index();   // フォーム利用者のIP（パラメータ ip）
            $table->string('remote_ip', 45)->nullable();     // 送信元サーバーの実IP
            $table->json('payload')->nullable();             // 受信データ全体（api_key は除外）
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_logs');
    }
};
