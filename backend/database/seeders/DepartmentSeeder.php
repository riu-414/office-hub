<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['総務部', '営業部', '開発部'] as $name) {
            Department::firstOrCreate(['name' => $name]);
        }
    }
}
