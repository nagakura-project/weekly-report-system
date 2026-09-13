<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('weekly_report_id')->comment('対象の週報');
            $table->foreignId('operated_by')->comment('操作者');
            $table->enum('action', ['submit', 'approve', 'return', 'cancel_approval'])->comment('操作種別');
            $table->enum('from_status', ['draft', 'submitted', 'approved', 'returned'])->comment('遷移前の状態');
            $table->enum('to_status', ['draft', 'submitted', 'approved', 'returned'])->comment('遷移後の状態');
            $table->text('reason')->nullable()->comment('理由');
            $table->timestamps();

            $table->index(['weekly_report_id', 'created_at']);

            $table->foreign('weekly_report_id')->references('id')->on('weekly_reports')->cascadeOnDelete();
            $table->foreign('operated_by')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_status_histories');
    }
};
