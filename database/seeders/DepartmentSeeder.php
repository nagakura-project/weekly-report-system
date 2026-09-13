<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['name' => '営業部', 'sort_order' => 1],
            ['name' => '開発部', 'sort_order' => 2],
            ['name' => '管理部', 'sort_order' => 3],
        ];

        foreach ($departments as $department) {
            Department::query()->updateOrCreate(
                ['name' => $department['name']],
                ['sort_order' => $department['sort_order']]
            );
        }
    }
}
