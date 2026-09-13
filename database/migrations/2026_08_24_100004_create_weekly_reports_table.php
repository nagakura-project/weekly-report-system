<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->comment('提出者');
            $table->foreignId('weekly_period_id')->comment('対象の週次期間');
            $table->text('achievement')->nullable()->comment('今週の実績');
            $table->text('plan')->nullable()->comment('来週の予定');
            $table->text('issue')->nullable()->comment('課題・相談事項');
            $table->enum('status', ['draft', 'submitted', 'approved', 'returned'])
                ->default('draft')->comment('状態');
            $table->dateTime('submitted_at')->nullable()->comment('提出日時');
            $table->boolean('is_late')->default(false)->comment('遅延して提出されたか');
            $table->foreignId('approved_by')->nullable()->comment('承認者');
            $table->dateTime('approved_at')->nullable()->comment('承認日時');
            $table->timestamps();

            $table->unique(['user_id', 'weekly_period_id']);
            $table->index(['weekly_period_id', 'status']);
            $table->index('status');

            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('weekly_period_id')->references('id')->on('weekly_periods')->restrictOnDelete();
            $table->foreign('approved_by')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_reports');
    }
};
