<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->comment('宛先の利用者');
            $table->foreignId('weekly_period_id')->comment('対象の週次期間');
            $table->dateTime('sent_at')->nullable()->comment('送信日時');
            $table->enum('result', ['success', 'failed'])->nullable()->comment('送信結果。NULLは送信待ち');
            $table->text('error_message')->nullable()->comment('失敗時のエラー内容');
            $table->timestamps();

            $table->unique(['user_id', 'weekly_period_id']);
            $table->index('weekly_period_id');

            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('weekly_period_id')->references('id')->on('weekly_periods')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_logs');
    }
};
