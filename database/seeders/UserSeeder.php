<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * 初期利用者を投入する。
     *
     * 管理者は2名作成し、承認者を相互に設定する。これにより approver_id が
     * NULL の利用者が残らない状態にする（DB設計書 7.1）。
     */
    public function run(): void
    {
        $sales_department = Department::query()->where('name', '営業部')->firstOrFail();
        $development_department = Department::query()->where('name', '開発部')->firstOrFail();
        $management_department = Department::query()->where('name', '管理部')->firstOrFail();

        $initial_password = Hash::make('password');

        $yamada = $this->upsertUser([
            'employee_number' => 'E-0001',
            'name' => '山田 太郎',
            'email' => 'yamada@example.com',
            'password' => $initial_password,
            'role' => UserRole::ADMIN,
            'status' => UserStatus::ACTIVE,
            'department_id' => $sales_department->id,
        ]);

        $tanaka = $this->upsertUser([
            'employee_number' => 'E-0002',
            'name' => '田中 三郎',
            'email' => 'tanaka@example.com',
            'password' => $initial_password,
            'role' => UserRole::ADMIN,
            'status' => UserStatus::ACTIVE,
            'department_id' => $management_department->id,
        ]);

        // 管理者どうしで承認者を相互に設定する
        $yamada->update(['approver_id' => $tanaka->id]);
        $tanaka->update(['approver_id' => $yamada->id]);

        $members = [
            [
                'employee_number' => 'E-0012',
                'name' => '佐藤 花子',
                'email' => 'sato@example.com',
                'department_id' => $sales_department->id,
                'approver_id' => $yamada->id,
                'deputy_approver_id' => $tanaka->id,
                'status' => UserStatus::ACTIVE,
            ],
            [
                'employee_number' => 'E-0021',
                'name' => '鈴木 一郎',
                'email' => 'suzuki@example.com',
                'department_id' => $development_department->id,
                'approver_id' => $tanaka->id,
                'deputy_approver_id' => $yamada->id,
                'status' => UserStatus::ACTIVE,
            ],
            [
                'employee_number' => 'E-0022',
                'name' => '高橋 次郎',
                'email' => 'takahashi@example.com',
                'department_id' => $development_department->id,
                'approver_id' => $tanaka->id,
                'deputy_approver_id' => $yamada->id,
                'status' => UserStatus::SUSPENDED,
            ],
        ];

        foreach ($members as $member) {
            $this->upsertUser($member + [
                'password' => $initial_password,
                'role' => UserRole::MEMBER,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function upsertUser(array $attributes): User
    {
        return User::query()->updateOrCreate(
            ['employee_number' => $attributes['employee_number']],
            $attributes
        );
    }
}
