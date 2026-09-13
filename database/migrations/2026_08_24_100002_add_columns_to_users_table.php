<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('employee_number', 20)->after('id')->comment('社員番号');
            $table->enum('role', ['member', 'admin'])->default('member')->after('password')->comment('権限');
            $table->enum('status', ['active', 'suspended'])->default('active')->after('role')->comment('状態');
            $table->foreignId('department_id')->after('status')->comment('所属部署');
            $table->foreignId('approver_id')->nullable()->after('department_id')->comment('主承認者');
            $table->foreignId('deputy_approver_id')->nullable()->after('approver_id')->comment('代理承認者');

            $table->unique('employee_number');
            $table->index(['status', 'role']);

            $table->foreign('department_id')->references('id')->on('departments')->restrictOnDelete();
            $table->foreign('approver_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('deputy_approver_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropForeign(['approver_id']);
            $table->dropForeign(['deputy_approver_id']);
            $table->dropUnique(['employee_number']);
            $table->dropIndex(['status', 'role']);
            $table->dropColumn([
                'employee_number',
                'role',
                'status',
                'department_id',
                'approver_id',
                'deputy_approver_id',
            ]);
        });
    }
};
