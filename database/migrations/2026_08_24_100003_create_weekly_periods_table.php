<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_periods', function (Blueprint $table) {
            $table->id();
            $table->date('start_date')->unique()->comment('対象週の開始日（月曜日）');
            $table->date('end_date')->comment('対象週の終了日（日曜日）');
            $table->dateTime('submission_deadline')->comment('提出期限');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_periods');
    }
};
